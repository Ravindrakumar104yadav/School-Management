<?php

namespace App\Http\Controllers;

use App\Ai\Agents\GeminiAssistant;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Streaming\Events\TextDelta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChatController extends Controller
{
    private const SESSION_KEY = 'gemini_chat_history';
    private const CONVERSATIONS_KEY = 'gemini_chat_conversations';
    private const ACTIVE_CONVERSATION_KEY = 'gemini_active_conversation';

    public function index(Request $request): View
    {
        $session = $request->session();
        $conversations = $session->get(self::CONVERSATIONS_KEY, []);
        $activeId = $session->get(self::ACTIVE_CONVERSATION_KEY);

        if (! $activeId) {
            $legacyMessages = $session->get(self::SESSION_KEY, []);
            $activeId = (string) Str::uuid();
            $session->put(self::ACTIVE_CONVERSATION_KEY, $activeId);

            if ($legacyMessages !== []) {
                $conversations[$activeId] = $this->makeConversation($legacyMessages);
                $session->put(self::CONVERSATIONS_KEY, $conversations);
            }
        }

        return view('chat.index', [
            'messages' => $conversations[$activeId]['messages'] ?? $session->get(self::SESSION_KEY, []),
            'conversations' => $this->conversationList($conversations),
            'activeConversationId' => $activeId,
        ]);
    }

    public function send(Request $request): JsonResponse|StreamedResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $session = $request->session();
        $conversations = $session->get(self::CONVERSATIONS_KEY, []);
        $activeId = $session->get(self::ACTIVE_CONVERSATION_KEY, (string) Str::uuid());
        $messages = $conversations[$activeId]['messages'] ?? $session->get(self::SESSION_KEY, []);
        $history = array_slice($messages, -12);

        try {
            $stream = (new GeminiAssistant($history))->stream($validated['message'], timeout: 30);
        } catch (ProviderOverloadedException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Gemini is busy right now. Please try again shortly.',
            ], 503);
        } catch (ProviderConnectionException $exception) {
            report($exception);

            return response()->json([
                'message' => 'The server could not connect to Gemini. Check its internet or proxy settings, then try again.',
            ], 503);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Gemini could not be reached right now. Please try again in a moment.',
            ], 503);
        }

        return response()->stream(function () use ($stream, $messages, $conversations, $activeId, $validated, $session): \Generator {
            $reply = '';

            try {
                foreach ($stream as $event) {
                    if ($event instanceof TextDelta) {
                        $reply .= $event->delta;

                        yield $this->streamEvent('delta', ['delta' => $event->delta]);
                    }
                }

                $messages[] = ['role' => 'user', 'content' => $validated['message']];
                $messages[] = ['role' => 'assistant', 'content' => $reply];
                $conversations[$activeId] = $this->makeConversation($messages, $conversations[$activeId]['title'] ?? null);
                $session->put(self::CONVERSATIONS_KEY, $conversations);
                $session->put(self::ACTIVE_CONVERSATION_KEY, $activeId);
                $session->put(self::SESSION_KEY, $messages);
                $session->save();

                yield $this->streamEvent('done', [
                    'done' => true,
                    'active_id' => $activeId,
                    'conversations' => $this->conversationList($conversations),
                ]);
            } catch (ProviderOverloadedException $exception) {
                report($exception);

                yield $this->streamEvent('error', [
                    'message' => 'Gemini is busy right now. Please try again shortly.',
                ]);
            } catch (ProviderConnectionException $exception) {
                report($exception);

                yield $this->streamEvent('error', [
                    'message' => 'The server could not connect to Gemini. Check its internet or proxy settings, then try again.',
                ]);
            } catch (Throwable $exception) {
                report($exception);

                yield $this->streamEvent('error', [
                    'message' => 'Gemini could not complete the response. Please try again.',
                ]);
            }
        }, headers: [
            'Cache-Control' => 'no-cache, no-transform',
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $request->session()->put(self::ACTIVE_CONVERSATION_KEY, (string) Str::uuid());
        $request->session()->forget(self::SESSION_KEY);

        return response()->json([
            'cleared' => true,
            'active_id' => $request->session()->get(self::ACTIVE_CONVERSATION_KEY),
            'conversations' => $this->conversationList($request->session()->get(self::CONVERSATIONS_KEY, [])),
        ]);
    }

    public function select(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'conversation_id' => ['required', 'string'],
        ]);
        $conversations = $request->session()->get(self::CONVERSATIONS_KEY, []);
        $conversationId = $validated['conversation_id'];

        if (! isset($conversations[$conversationId])) {
            return response()->json(['message' => 'That chat could not be found.'], 404);
        }

        $messages = $conversations[$conversationId]['messages'];
        $request->session()->put(self::ACTIVE_CONVERSATION_KEY, $conversationId);
        $request->session()->put(self::SESSION_KEY, $messages);

        return response()->json([
            'messages' => $messages,
            'conversations' => $this->conversationList($conversations),
        ]);
    }

    private function makeConversation(array $messages, ?string $title = null): array
    {
        $firstUserMessage = collect($messages)->firstWhere('role', 'user')['content'] ?? 'New chat';

        return [
            'title' => $title ?: Str::limit(trim($firstUserMessage), 48),
            'messages' => array_slice($messages, -100),
            'updated_at' => now()->timestamp,
        ];
    }

    private function conversationList(array $conversations): array
    {
        $list = [];

        foreach ($conversations as $id => $conversation) {
            $list[] = [
                'id' => (string) $id,
                'title' => $conversation['title'] ?? 'New chat',
                'updated_at' => $conversation['updated_at'] ?? 0,
            ];
        }

        usort($list, fn (array $a, array $b): int => $b['updated_at'] <=> $a['updated_at']);

        return $list;
    }

    private function streamEvent(string $event, array $data): string
    {
        return 'event: '.$event."\n".
            'data: '.json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n\n";
    }
}
