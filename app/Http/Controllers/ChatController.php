<?php

namespace App\Http\Controllers;

use App\Ai\Agents\GeminiAssistant;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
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

    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $history = array_slice($request->session()->get(self::SESSION_KEY, []), -12);

        try {
            $response = (new GeminiAssistant($history))->prompt($validated['message'], timeout: 30);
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

        $history[] = ['role' => 'user', 'content' => $validated['message']];
        $history[] = ['role' => 'assistant', 'content' => $response->text];

        $request->session()->put(self::SESSION_KEY, array_slice($history, -12));

        return response()->json(['reply' => $response->text]);
    }

    public function clear(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['cleared' => true]);
    }
}
