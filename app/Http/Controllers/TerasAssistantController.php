<?php

namespace App\Http\Controllers;

use App\Models\RiwayatPenanganan;
use App\Models\TiketLaporan;
use App\Models\User;
use App\Services\TerasContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class TerasAssistantController extends Controller
{
    private const SESSION_KEY = 'teras_chat_history';

    private const MAX_HISTORY = 6;

    private const MAX_UI_HISTORY = 20;

    private const MAX_ASSISTANT_HISTORY_CHARS = 280;

    private const MAX_OUTPUT_TOKENS = 280;

    public function chat(Request $request, TerasContextService $context): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:500'],
            'force_ai' => ['nullable', 'boolean'],
        ], [
            'message.required' => 'Tulis pesan terlebih dahulu.',
            'message.max' => 'Pesan maksimal 500 karakter agar tetap ringkas.',
        ]);

        $user = Auth::user();
        $userMessage = trim($validated['message']);
        $forceAi = (bool) ($validated['force_ai'] ?? false);
        $history = $request->session()->get(self::SESSION_KEY, []);

        $quotaLimit = max(1, (int) ($user->role === 'admin'
            ? config('services.class_ai.admin_daily_quota', 50)
            : config('services.class_ai.daily_quota', 20)));
        $quotaKey = "teras_quota:{$user->id}:".now()->toDateString();
        $usedToday = (int) Cache::get($quotaKey, 0);

        // 1. Zero-token hybrid fast path (skipped when user explicitly clicks "Tanya AI")
        if (! $forceAi) {
            $fastReply = $context->tryFastPath($user, $userMessage);
            if ($fastReply !== null) {
                return $this->respond(
                    $request,
                    $context,
                    $history,
                    $userMessage,
                    $fastReply,
                    'local',
                    max(0, $quotaLimit - $usedToday),
                    $quotaLimit
                );
            }
        }

        // 2. Check per-user daily AI quota before calling external API
        $apiKey = (string) config('services.class_ai.api_key');
        $baseUrl = rtrim((string) config('services.class_ai.base_url'), '/');
        $model = (string) config('services.class_ai.model', 'deepseek-v4.1-flash');

        $mode = 'offline';
        $reply = null;

        if ($usedToday >= $quotaLimit) {
            $mode = 'quota';
            $reply = "Kuota AI harian kamu ({$quotaLimit} pesan) sudah habis. Tenang, mode cepat dari database tetap aktif — coba ketik *status lapor RT*, *tagihan belum lunas*, atau *status tiket*.";
        } elseif ($apiKey !== '' && $baseUrl !== '') {
            Cache::add($quotaKey, 0, now()->endOfDay());
            $reserved = (int) Cache::increment($quotaKey);

            if ($reserved > $quotaLimit) {
                Cache::decrement($quotaKey);
                $usedToday = $quotaLimit;
                $mode = 'quota';
                $reply = "Kuota AI harian kamu ({$quotaLimit} pesan) sudah habis. Tenang, mode cepat dari database tetap aktif — coba ketik *status lapor RT*, *tagihan belum lunas*, atau *status tiket*.";
            } else {
                $usedToday = $reserved;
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

                            $usage = $response->json('usage');
                            if (is_array($usage)) {
                                $today = now()->toDateString();
                                $totalTokens = max(0, (int) ($usage['total_tokens'] ?? 0));
                                $tokensKey = "teras_tokens_today:{$today}";
                                $callsKey = "teras_calls_today:{$today}";

                                Cache::add($tokensKey, 0, now()->endOfDay());
                                Cache::increment($tokensKey, $totalTokens);
                                Cache::add($callsKey, 0, now()->endOfDay());
                                Cache::increment($callsKey);

                                Log::info('Teras token usage', [
                                    'user_id' => $user->id,
                                    'model' => $model,
                                    'prompt_tokens' => $usage['prompt_tokens'] ?? null,
                                    'completion_tokens' => $usage['completion_tokens'] ?? null,
                                    'total_tokens' => $totalTokens,
                                ]);
                            }
                        }
                    } else {
                        Log::warning('Teras Class AI error', ['status' => $response->status()]);
                    }
                } catch (Throwable $e) {
                    Log::warning('Teras Class AI exception', ['error' => $e->getMessage()]);
                }

                if ($reply === null) {
                    $usedToday = max(0, (int) Cache::decrement($quotaKey));
                }
            }
        }

        if ($reply === null) {
            $mode = 'offline';
            $reply = $context->offlineFallback($user, $userMessage);
        }

        return $this->respond(
            $request,
            $context,
            $history,
            $userMessage,
            $reply,
            $mode,
            max(0, $quotaLimit - $usedToday),
            $quotaLimit
        );
    }

    public function createTicket(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'penghuni' && $user->unit_id !== null, 403, 'Hanya penghuni yang sudah memiliki unit yang dapat membuat laporan.');

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:3', 'max:255'],
            'kategori' => ['required', Rule::in(['air', 'listrik', 'wifi', 'kebersihan', 'lainnya'])],
            'deskripsi' => ['required', 'string', 'min:5', 'max:5000'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'draft_id' => ['nullable', 'string', 'max:64'],
            'message_index' => ['nullable', 'integer', 'min:0'],
        ], [
            'judul.required' => 'Judul laporan wajib diisi.',
            'kategori.in' => 'Kategori laporan tidak valid.',
            'deskripsi.required' => 'Deskripsi laporan wajib diisi.',
            'foto_bukti.image' => 'File bukti harus berupa gambar.',
            'foto_bukti.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto_bukti.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        // Prevent accidental duplicate submission within 10 minutes
        $duplicate = TiketLaporan::where('user_id', $user->id)
            ->where('unit_id', $user->unit_id)
            ->whereIn('status', ['pending', 'proses'])
            ->whereRaw('LOWER(judul) = ?', [mb_strtolower(trim($validated['judul']))])
            ->where('created_at', '>=', now()->subMinutes(10))
            ->first();

        if ($duplicate) {
            return response()->json([
                'message' => 'Laporan serupa (#'.str_pad((string) $duplicate->id, 4, '0', STR_PAD_LEFT).') baru saja dikirim dalam 10 menit terakhir.',
                'ticket_id' => $duplicate->id,
                'ticket_code' => '#'.str_pad((string) $duplicate->id, 4, '0', STR_PAD_LEFT),
                'ticket_url' => route('tickets.show', $duplicate),
            ], 409);
        }

        $fotoPath = $request->hasFile('foto_bukti')
            ? $request->file('foto_bukti')->store('tiket', 'public')
            : null;

        $ticket = TiketLaporan::create([
            'user_id' => $user->id,
            'unit_id' => $user->unit_id,
            'judul' => trim($validated['judul']),
            'kategori' => $validated['kategori'],
            'deskripsi' => trim($validated['deskripsi']),
            'foto_bukti' => $fotoPath,
            'status' => 'pending',
        ]);

        $ticketCode = '#'.str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT);
        $ticketUrl = route('tickets.show', $ticket);
        $fotoNote = $fotoPath ? ' beserta foto bukti' : '';

        // Mark draft inside session history as sent so it persists across refreshes
        $history = $request->session()->get(self::SESSION_KEY, []);
        $draftId = $validated['draft_id'] ?? null;
        $marked = false;
        if ($draftId !== null && $draftId !== '') {
            foreach ($history as $i => $item) {
                if (($item['draft']['draft_id'] ?? null) === $draftId) {
                    $history[$i]['draft']['sent_ticket_code'] = $ticketCode;
                    $history[$i]['draft']['sent_ticket_url'] = $ticketUrl;
                    $marked = true;
                    break;
                }
            }
        }
        $idx = $validated['message_index'] ?? null;
        if (! $marked && $idx !== null && isset($history[$idx]['draft'])) {
            $history[$idx]['draft']['sent_ticket_code'] = $ticketCode;
            $history[$idx]['draft']['sent_ticket_url'] = $ticketUrl;
        }
        $replyText = "Siap! Laporan **{$ticketCode}** ({$ticket->judul}){$fotoNote} sudah Teras kirim ke pengelola dengan status `pending`.";
        $history[] = [
            'role' => 'assistant',
            'content' => $replyText,
            'mode' => 'local',
            'actions' => [['label' => "Lihat Tiket {$ticketCode}", 'url' => $ticketUrl]],
        ];
        $request->session()->put(self::SESSION_KEY, array_slice($history, -self::MAX_UI_HISTORY));

        return response()->json([
            'status' => 'created',
            'ticket_id' => $ticket->id,
            'ticket_code' => $ticketCode,
            'ticket_url' => $ticketUrl,
            'reply' => $replyText,
            'actions' => [['label' => "Lihat Tiket {$ticketCode}", 'url' => $ticketUrl]],
        ], 201);
    }

    public function verifyRt(Request $request, User $user): JsonResponse
    {
        abort_unless(Auth::user()?->role === 'admin', 403);
        abort_unless($user->role === 'penghuni', 404);

        if (empty($user->nik) || empty($user->asal_daerah)) {
            return response()->json([
                'message' => 'Data NIK dan asal daerah penghuni belum lengkap.',
            ], 422);
        }

        $user->update(['status_lapor_rt' => 'tercatat_rt']);

        $this->markAdminCardDone($request, (string) $request->input('card_id', ''), 'Tercatat RT');

        $reply = "Siap! Status lapor diri RT/RW **{$user->name}** sudah diverifikasi menjadi `Tercatat RT`.";

        return response()->json([
            'status' => 'verified',
            'reply' => $reply,
            'actions' => [
                ['label' => 'Cetak Bukti Lapor PDF', 'url' => route('admin.penghuni.surat-lapor', $user)],
                ['label' => 'Data Penghuni', 'url' => route('admin.penghuni.index')],
            ],
        ]);
    }

    public function logPenanganan(Request $request): JsonResponse
    {
        $admin = Auth::user();
        abort_unless($admin && $admin->role === 'admin', 403);

        $validated = $request->validate([
            'tiket_id' => ['required', 'integer', 'exists:tiket_laporans,id'],
            'status_update' => ['required', Rule::in(['pending', 'proses', 'selesai'])],
            'catatan' => ['required', 'string', 'min:3', 'max:500'],
            'card_id' => ['nullable', 'string', 'max:64'],
        ], [
            'catatan.required' => 'Catatan penanganan wajib diisi.',
        ]);

        $tiket = DB::transaction(function () use ($validated, $admin) {
            $tiket = TiketLaporan::findOrFail($validated['tiket_id']);
            RiwayatPenanganan::create([
                'tiket_laporan_id' => $tiket->id,
                'admin_id' => $admin->id,
                'status_update' => $validated['status_update'],
                'catatan' => trim($validated['catatan']),
            ]);
            $tiket->update(['status' => $validated['status_update']]);

            return $tiket;
        });

        $code = '#'.str_pad((string) $tiket->id, 4, '0', STR_PAD_LEFT);
        $this->markAdminCardDone($request, (string) ($validated['card_id'] ?? ''), "Tersimpan ({$validated['status_update']})");

        $reply = "Progres tiket **{$code}** berhasil dicatat dengan status `{$validated['status_update']}`.";

        return response()->json([
            'status' => 'logged',
            'reply' => $reply,
            'actions' => [['label' => "Lihat Tiket {$code}", 'url' => route('penanganan.tiket.show', $tiket)]],
        ], 201);
    }

    public function cancelDraft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'draft_id' => ['nullable', 'string', 'max:64'],
            'message_index' => ['nullable', 'integer', 'min:0'],
        ]);

        $history = $request->session()->get(self::SESSION_KEY, []);
        $draftId = $validated['draft_id'] ?? null;
        $updated = false;

        if ($draftId !== null && $draftId !== '') {
            foreach ($history as $i => $item) {
                if (($item['draft']['draft_id'] ?? null) === $draftId) {
                    $history[$i]['draft']['canceled'] = true;
                    $updated = true;
                    break;
                }
            }
        }

        $idx = $validated['message_index'] ?? null;
        if (! $updated && $idx !== null && isset($history[$idx]['draft'])) {
            $history[$idx]['draft']['canceled'] = true;
            $updated = true;
        }

        if ($updated) {
            $request->session()->put(self::SESSION_KEY, $history);
        }

        return response()->json(['status' => 'canceled']);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['status' => 'ok']);
    }

    private function markAdminCardDone(Request $request, string $cardId, string $doneLabel): void
    {
        if ($cardId === '') {
            return;
        }

        $history = $request->session()->get(self::SESSION_KEY, []);
        foreach ($history as $i => $item) {
            if (! isset($item['admin_cards']) || ! is_array($item['admin_cards'])) {
                continue;
            }
            foreach ($item['admin_cards'] as $j => $card) {
                if (($card['card_id'] ?? null) === $cardId) {
                    $history[$i]['admin_cards'][$j]['done_label'] = $doneLabel;
                    $request->session()->put(self::SESSION_KEY, $history);

                    return;
                }
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $history
     */
    private function respond(
        Request $request,
        TerasContextService $context,
        array $history,
        string $userMessage,
        string $reply,
        string $mode,
        int $quotaRemaining,
        int $quotaLimit
    ): JsonResponse {
        $user = Auth::user();
        $extracted = $user->role === 'penghuni' && $user->unit_id !== null
            ? $context->extractDraftTicket($reply)
            : null;
        $displayReply = $extracted !== null ? $context->stripDraftJsonBlock($reply) : $reply;
        if ($displayReply === '') {
            $displayReply = 'Teras sudah siapkan draft laporan di bawah. Silakan cek atau edit sebelum dikirim.';
        }

        $actions = $context->suggestActions($user, $userMessage, $reply);
        $waLinks = $context->buildAdminWaLinks($user, $userMessage);
        $adminCards = $context->buildAdminActionCards($user, $userMessage);
        $draft = null;

        if ($extracted !== null) {
            $user->loadMissing('unit');
            $draft = array_merge($extracted, [
                'draft_id' => (string) Str::uuid(),
                'unit' => $user->unit?->nama_unit ?? 'Unit Anda',
                'edit_url' => route('tickets.create', $extracted),
            ]);
            $actions = array_values(array_filter(
                $actions,
                fn (array $a) => ($a['label'] ?? '') !== 'Pakai Draft Laporan'
            ));
        }

        $history[] = ['role' => 'user', 'content' => $userMessage];
        $history[] = [
            'role' => 'assistant',
            'content' => $displayReply,
            'mode' => $mode,
            'actions' => $actions,
            'wa_links' => $waLinks,
            'admin_cards' => $adminCards,
            'draft' => $draft,
            'prompt' => $userMessage,
        ];
        $trimmed = array_slice($history, -self::MAX_UI_HISTORY);
        $request->session()->put(self::SESSION_KEY, $trimmed);

        return response()->json([
            'reply' => $displayReply,
            'mode' => $mode,
            'actions' => $actions,
            'wa_links' => $waLinks,
            'admin_cards' => $adminCards,
            'draft' => $draft,
            'message_index' => count($trimmed) - 1,
            'quota_remaining' => $quotaRemaining,
            'quota_limit' => $quotaLimit,
        ]);
    }
}
