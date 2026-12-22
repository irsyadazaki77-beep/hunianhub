<?php

namespace App\Http\Controllers;

use App\Services\TerasContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TerasAssistantController extends Controller
{
    private const SESSION_KEY = 'teras_chat_history';

    private const MAX_HISTORY = 6;

    private const MAX_ASSISTANT_HISTORY_CHARS = 280;

    private const MAX_OUTPUT_TOKENS = 260;

    public function chat(Request $request, TerasContextService $context): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:500'],
        ], [
            'message.required' => 'Tulis pesan terlebih dahulu.',
            'message.max' => 'Pesan maksimal 500 karakter agar tetap ringkas.',
        ]);

        $user = Auth::user();
        $userMessage = trim($validated['message']);
        $history = $request->session()->get(self::SESSION_KEY, []);

        // 1. Zero-token hybrid fast path for greetings, FAQs, and live DB lookups
        $fastReply = $context->tryFastPath($user, $userMessage);
        if ($fastReply !== null) {
            return $this->respond($request, $context, $history, $userMessage, $fastReply, 'local');
        }

        // 2. Check per-user daily AI quota before calling external API
        $quotaLimit = max(1, (int) config('services.class_ai.daily_quota', 20));
        $quotaKey = "teras_quota:{$user->id}:".now()->toDateString();
        $usedToday = (int) Cache::get($quotaKey, 0);

        $apiKey = (string) config('services.class_ai.api_key');
        $baseUrl = rtrim((string) config('services.class_ai.base_url'), '/');
        $model = (string) config('services.class_ai.model', 'deepseek-v4.1-flash');

        $mode = 'offline';
        $reply = null;

        if ($usedToday >= $quotaLimit) {
            $mode = 'quota';
            $reply = "Kuota AI harian kamu ({$quotaLimit} pesan) sudah habis. Tenang, mode cepat dari database tetap aktif — coba ketik *status lapor RT*, *tagihan belum lunas*, atau *status tiket*.";
        } elseif ($apiKey !== '' && $baseUrl !== '') {
            $messages = [
                ['role' => 'system', 'content' => $context->buildSystemPrompt($user)],
            ];

            foreach (array_slice($history, -self::MAX_HISTORY) as $item) {
                if (isset($item['role'], $item['content']) && in_array($item['role'], ['user', 'assistant'], true)) {
                    $content = (string) $item['content'];
                    if ($item['role'] === 'assistant' && mb_strlen($content) > self::MAX_ASSISTANT_HISTORY_CHARS) {
                        $content = mb_substr($content, 0, self::MAX_ASSISTANT_HISTORY_CHARS).'...';
                    }
                    $messages[] = ['role' => $item['role'], 'content' => $content];
                }
            }

            $messages[] = ['role' => 'user', 'content' => $userMessage];

            try {
                $response = Http::connectTimeout(5)
                    ->timeout(15)
                    ->withToken($apiKey)
                    ->acceptJson()
                    ->post("{$baseUrl}/chat/completions", [
                        'model' => $model,
                        'messages' => $messages,
                        'max_tokens' => self::MAX_OUTPUT_TOKENS,
                        'temperature' => 0.3,
                    ]);

                if ($response->successful()) {
                    $content = $response->json('choices.0.message.content');
                    if (is_string($content) && trim($content) !== '') {
                        $reply = trim($content);
                        $mode = 'ai';
                        Cache::put($quotaKey, $usedToday + 1, now()->endOfDay());

                        $usage = $response->json('usage');
                        if (is_array($usage)) {
                            Log::info('Teras token usage', [
                                'user_id' => $user->id,
                                'model' => $model,
                                'prompt_tokens' => $usage['prompt_tokens'] ?? null,
                                'completion_tokens' => $usage['completion_tokens'] ?? null,
                                'total_tokens' => $usage['total_tokens'] ?? null,
                            ]);
                        }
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

        return $this->respond($request, $context, $history, $userMessage, $reply, $mode);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['status' => 'ok']);
    }

    /**
     * @param  array<int, array<string, string>>  $history
     */
    private function respond(
        Request $request,
        TerasContextService $context,
        array $history,
        string $userMessage,
        string $reply,
        string $mode
    ): JsonResponse {
        $history[] = ['role' => 'user', 'content' => $userMessage];
        $history[] = ['role' => 'assistant', 'content' => $reply, 'mode' => $mode];
        $request->session()->put(self::SESSION_KEY, array_slice($history, -self::MAX_HISTORY));

        return response()->json([
            'reply' => $reply,
            'mode' => $mode,
            'actions' => $context->suggestActions(Auth::user(), $userMessage, $reply),
        ]);
    }
}
