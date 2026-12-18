<?php

namespace App\Http\Controllers;

use App\Ai\Agents\GeminiAssistant;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Streaming\Events\TextDelta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ChatController extends Controller
{
    private const SESSION_KEY = 'gemini_chat_history';

    public function index(Request $request): View
    {
        return view('chat.index', [
            'messages' => $request->session()->get(self::SESSION_KEY, []),
        ]);
    }

    public function send(Request $request): JsonResponse|StreamedResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $history = array_slice($request->session()->get(self::SESSION_KEY, []), -12);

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

        $session = $request->session();

        return response()->stream(function () use ($stream, $history, $validated, $session): \Generator {
            $reply = '';

            try {
                foreach ($stream as $event) {
                    if ($event instanceof TextDelta) {
                        $reply .= $event->delta;

                        yield $this->streamEvent('delta', ['delta' => $event->delta]);
                    }
                }

                $history[] = ['role' => 'user', 'content' => $validated['message']];
                $history[] = ['role' => 'assistant', 'content' => $reply];

                $session->put(self::SESSION_KEY, array_slice($history, -12));
                $session->save();

                yield $this->streamEvent('done', ['done' => true]);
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
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['cleared' => true]);
    }

    private function streamEvent(string $event, array $data): string
    {
        return 'event: '.$event."\n".
            'data: '.json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n\n";
    }
}
