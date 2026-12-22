<?php

namespace App\Http\Controllers;

use App\Services\TerasContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TerasAssistantController extends Controller
{
    private const SESSION_KEY = 'teras_chat_history';

    private const MAX_HISTORY = 12;

    public function chat(Request $request, TerasContextService $context): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:1000'],
        ], [
            'message.required' => 'Tulis pesan terlebih dahulu.',
            'message.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $user = Auth::user();
        $userMessage = trim($validated['message']);
        $history = $request->session()->get(self::SESSION_KEY, []);

        $apiKey = (string) config('services.class_ai.api_key');
        $baseUrl = rtrim((string) config('services.class_ai.base_url'), '/');
        $model = (string) config('services.class_ai.model', 'deepseek-v4.1-flash');

        $mode = 'online';
        $reply = null;

        if ($apiKey !== '' && $baseUrl !== '') {
            $messages = [
                ['role' => 'system', 'content' => $context->buildSystemPrompt($user)],
            ];

            foreach (array_slice($history, -self::MAX_HISTORY) as $item) {
                if (isset($item['role'], $item['content']) && in_array($item['role'], ['user', 'assistant'], true)) {
                    $messages[] = [
                        'role' => $item['role'],
                        'content' => (string) $item['content'],
                    ];
                }
            }

            $messages[] = ['role' => 'user', 'content' => $userMessage];

            try {
                $response = Http::timeout(25)
                    ->withToken($apiKey)
                    ->acceptJson()
                    ->post("{$baseUrl}/chat/completions", [
                        'model' => $model,
                        'messages' => $messages,
                        'max_tokens' => 450,
                        'temperature' => 0.4,
                    ]);

                if ($response->successful()) {
                    $content = $response->json('choices.0.message.content');
                    if (is_string($content) && trim($content) !== '') {
                        $reply = trim($content);
                    }
                } else {
                    Log::warning('Teras Class AI error', ['status' => $response->status()]);
                }
            } catch (Throwable $e) {
                Log::warning('Teras Class AI exception', ['error' => $e->getMessage()]);
            }
        }

        if ($reply === null) {
            $mode = 'offline';
            $reply = $context->offlineFallback($user, $userMessage);
        }

        $history[] = ['role' => 'user', 'content' => $userMessage];
        $history[] = ['role' => 'assistant', 'content' => $reply];
        $request->session()->put(self::SESSION_KEY, array_slice($history, -self::MAX_HISTORY));

        return response()->json([
            'reply' => $reply,
            'mode' => $mode,
            'actions' => $context->suggestActions($user, $userMessage, $reply),
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['status' => 'ok']);
    }
}
