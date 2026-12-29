<?php

namespace App\Services;

use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TerasContextService
{
    /**
     * Proactive greeting tailored to real pending priorities for each role.
     */
    public function buildProactiveGreeting(User $user): string
    {
        $firstName = Str::before($user->name, ' ') ?: $user->name;

        if ($user->role === 'admin') {
            $overdueRt = User::where('role', 'penghuni')
                ->where('status_lapor_rt', 'belum_lapor')
                ->where('created_at', '<=', now()->subDay())
                ->count();
            $pendingRt = User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count();
            $tiketTelat = TiketLaporan::whereIn('status', ['pending', 'proses'])
                ->where('created_at', '<=', now()->subDays(3))
                ->count();
            $iuranVerif = TagihanIuran::where('status', 'menunggu_verifikasi')->count();

            $items = [];
            if ($tiketTelat > 0) {
                $items[] = "**{$tiketTelat}** tiket lewat SLA >3 hari";
            }
            if ($overdueRt > 0) {
                $items[] = "**{$overdueRt}** penghuni overdue lapor RT >24 jam";
            }
            if ($pendingRt > 0) {
                $items[] = "**{$pendingRt}** antrean verifikasi RT/RW";
            }
            if ($iuranVerif > 0) {
                $items[] = "**{$iuranVerif}** bukti iuran menunggu verifikasi";
            }

            if (empty($items)) {
                return "Halo **{$firstName}**! Semua antrean prioritas aman hari ini. Ada yang ingin dicek atau dibuatkan draft pesan WA?";
            }

            return "Halo **{$firstName}**! Prioritas hari ini:\n- ".implode("\n- ", $items)."\n\nKlik **Prioritas hari ini** atau tanya detailnya ya.";
        }

        $items = [];
        $belumBayar = TagihanIuran::where('user_id', $user->id)->where('status', 'belum_bayar')->count();
        if ($belumBayar > 0) {
            $items[] = "**{$belumBayar}** tagihan iuran belum dibayar";
        }
        if ($user->status_lapor_rt === 'belum_lapor') {
            $items[] = 'Data wajib lapor RT/RW belum lengkap';
        } elseif ($user->status_lapor_rt === 'menunggu_verifikasi') {
            $items[] = 'Lapor diri RT/RW sedang menunggu verifikasi';
        }
        if (! $user->foto_ktp_path) {
            $items[] = 'Foto KTP belum diunggah di Profil Saya';
        }
        $tiketAktif = TiketLaporan::where('user_id', $user->id)->whereIn('status', ['pending', 'proses'])->count();
        if ($tiketAktif > 0) {
            $items[] = "**{$tiketAktif}** laporan fasilitas sedang dipantau";
        }

        if (empty($items)) {
            return "Halo **{$firstName}**! Semua administrasi & tagihanmu beres. Kalau ada keluhan fasilitas, ceritakan saja biar Teras bantu buatkan laporan.";
        }

        return "Halo **{$firstName}**! Info penting untukmu:\n- ".implode("\n- ", $items);
    }

    /**
     * Format a phone number into a WhatsApp click-to-chat URL with prefilled text.
     */
    public function formatWaUrl(?string $phone, string $message): ?string
    {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    /**
     * 0-token hybrid fast path for greetings, FAQs, and live DB status lookups.
     * Returns null when the question genuinely needs the LLM.
     */
    public function tryFastPath(User $user, string $message): ?string
    {
        $q = mb_strtolower(trim($message));

        // Greetings / thanks
        if (preg_match('/^(halo|hai|hi|hey|selamat (pagi|siang|sore|malam)|p|assalamualaikum)\b[!.? ]*$/iu', $q)) {
            return $this->buildProactiveGreeting($user);
        }

        if (preg_match('/^(makasih|terima kasih|thanks|thank you|oke|ok|siap)\b[!.? ]*$/iu', $q)) {
            return 'Sama-sama! Kalau ada kendala fasilitas atau butuh bantuan lagi, panggil **Teras** kapan saja ya.';
        }

        if ($user->role === 'admin') {
            // Admin direct ticket progress command: e.g. "catat progres tiket #0001 selesai: sudah diperbaiki"
            if ($this->parseAdminRiwayatCommand($message) !== null) {
                $cmd = $this->parseAdminRiwayatCommand($message);

                return "Teras siapkan kartu konfirmasi untuk mencatat progres tiket **{$cmd['ticket_code']}** ({$cmd['judul']}). Silakan cek status & catatan di bawah lalu klik **Simpan Progres**.";
            }

            $isAdminCopywriting = (bool) preg_match('/draft|buatkan|tulis(kan)?|pesan wa|whatsapp|pengumuman|rapikan/iu', $q);
            if ($isAdminCopywriting) {
                return null;
            }

            if (preg_match('/token|pemakaian ai|penggunaan ai|biaya ai/iu', $q)) {
                $today = now()->toDateString();
                $totalTokens = (int) Cache::get("teras_tokens_today:{$today}", 0);
                $totalCalls = (int) Cache::get("teras_calls_today:{$today}", 0);

                return "Statistik pemakaian AI Teras hari ini:\n"
                    ."- Panggilan AI: **{$totalCalls} kali**\n"
                    .'- Total token terpakai: **'.number_format($totalTokens, 0, ',', '.').' token**';
            }

            if (preg_match('/prioritas|terlambat|sla|urus duluan/iu', $q)) {
                return $this->adminPriorityReply();
            }

            if (preg_match('/keuangan|rupiah|pemasukan|tunggakan|rekap iuran|total lunas/iu', $q)) {
                $lunasSum = (int) TagihanIuran::where('status', 'lunas')->sum('nominal');
                $tunggakanSum = (int) TagihanIuran::where('status', '!=', 'lunas')->sum('nominal');
                $verifCount = TagihanIuran::where('status', 'menunggu_verifikasi')->count();

                return "Ringkasan keuangan iuran:\n"
                    .'- Sudah masuk (lunas): **Rp '.number_format($lunasSum, 0, ',', '.')."**\n"
                    .'- Belum lunas / tunggakan: **Rp '.number_format($tunggakanSum, 0, ',', '.')."**\n"
                    ."- Menunggu verifikasi: **{$verifCount} tagihan**";
            }

            if (preg_match('/unit kosong|kamar kosong|mana.*kosong/iu', $q)) {
                $kosong = Unit::where('status', 'kosong')->orderBy('nama_unit')->get(['nama_unit', 'tipe', 'nominal_iuran']);
                if ($kosong->isEmpty()) {
                    return 'Saat ini **seluruh unit sudah terisi** (0 unit kosong).';
                }
                $lines = $kosong->map(
                    fn ($u) => "- **{$u->nama_unit}** (`{$u->tipe}`) — Rp ".number_format($u->nominal_iuran, 0, ',', '.')
                )->implode("\n");

                return "Daftar unit kosong (**{$kosong->count()} unit**):\n{$lines}";
            }

            if (preg_match('/siapa.*(belum bayar|belum lunas|menunggak|nunggak)/iu', $q)) {
                $list = TagihanIuran::with(['user:id,name,no_hp', 'unit:id,nama_unit'])
                    ->where('status', '!=', 'lunas')
                    ->orderBy('created_at')
                    ->take(5)
                    ->get();

                if ($list->isEmpty()) {
                    return 'Semua tagihan iuran saat ini sudah **lunas**!';
                }
                $lines = $list->map(
                    fn ($t) => '- **'.($t->user->name ?? '-').'** ('.($t->unit->nama_unit ?? '-').') — '.$t->periode.': Rp '.number_format($t->nominal, 0, ',', '.').' (`'.$this->statusLabel($t->status).'`)'
                )->implode("\n");

                return "Tagihan belum lunas (maks 5):\n{$lines}\n\nGunakan tombol **Kirim WA** di bawah untuk mengirim pengingat otomatis.";
            }

            if (preg_match('/ringkasan|kondisi|hari ini|statistik|dashboard/iu', $q)) {
                return $this->adminSummaryReply();
            }

            if (preg_match('/penghuni|verifikasi|\brt\b|nonpermanen|ktp|overdue|lewat 24/iu', $q)) {
                $pending = User::with('unit:id,nama_unit')
                    ->where('role', 'penghuni')
                    ->where('status_lapor_rt', '!=', 'tercatat_rt')
                    ->orderBy('created_at')
                    ->take(5)
                    ->get();
                $tercatat = User::where('role', 'penghuni')->where('status_lapor_rt', 'tercatat_rt')->count();

                if ($pending->isEmpty()) {
                    return "Semua penghuni (**{$tercatat} orang**) sudah tercatat di RT/RW!";
                }

                $lines = $pending->map(function (User $u) {
                    $overdue = $u->isOverdueLaporRt() ? ' `>24 jam`' : '';

                    return '- **'.$u->name.'** ('.($u->unit->nama_unit ?? 'Tanpa unit').') — `'.$this->statusLabel($u->status_lapor_rt)."`{$overdue}";
                })->implode("\n");

                return "Status RT/RW (Tercatat: **{$tercatat}**):\n{$lines}";
            }

            if (preg_match('/tiket|laporan|aktif|pending/iu', $q)) {
                $aktif = TiketLaporan::with('unit:id,nama_unit')
                    ->whereIn('status', ['pending', 'proses'])
                    ->orderBy('created_at')
                    ->take(5)
                    ->get();
                $selesai = TiketLaporan::where('status', 'selesai')->count();

                if ($aktif->isEmpty()) {
                    return "Tidak ada tiket aktif! Total tiket selesai: **{$selesai}**.";
                }
                $lines = $aktif->map(function (TiketLaporan $t) {
                    $code = '#'.str_pad((string) $t->id, 4, '0', STR_PAD_LEFT);
                    $late = $t->created_at?->lte(now()->subDays(3)) ? ' `SLA >3hr`' : '';

                    return "- **{$code}** {$t->judul} (".($t->unit->nama_unit ?? '-').') — `'.$this->statusLabel($t->status)."`{$late}";
                })->implode("\n");

                return "Tiket aktif terlama (Selesai: **{$selesai}**):\n{$lines}\n\nTip: ketik *catat progres tiket #0001 proses: teknisi menuju lokasi* untuk langsung buat kartu konfirmasi.";
            }

            if (preg_match('/tagihan|iuran|bayar/iu', $q)) {
                $verif = TagihanIuran::where('status', 'menunggu_verifikasi')->count();
                $belum = TagihanIuran::where('status', 'belum_bayar')->count();
                $lunas = TagihanIuran::where('status', 'lunas')->count();

                return "Rekap tagihan iuran:\n"
                    ."- Perlu verifikasi: **{$verif}**\n"
                    ."- Belum bayar: **{$belum}**\n"
                    ."- Lunas: **{$lunas}**";
            }

            if (preg_match('/rekap|export|excel|xlsx|csv|pdf/iu', $q)) {
                return "Export yang tersedia saat ini:\n"
                    ."- **Penduduk Nonpermanen RT/RW:** PDF, Excel (`.xlsx`), CSV, & Surat Bukti Lapor PDF per penghuni\n"
                    ."- **Tracking & Riwayat Penanganan:** Export PDF & Excel\n"
                    .'- **Tagihan Iuran:** Kuitansi PDF (saat lunas) & Laporan Rekap PDF (download/preview).';
            }

            return null;
        }

        if (preg_match('/kontak (darurat|pengelola|admin)|nomor (darurat|pengelola|admin)|wa pengelola|hubungi admin/iu', $q)) {
            $admin = User::where('role', 'admin')->first(['name', 'no_hp', 'email']);
            $kontak = $admin?->no_hp ? "{$admin->name}: `{$admin->no_hp}`" : ($admin?->email ?? 'hubungi pengelola');

            return "Kontak pengelola HunianHub:\n- {$kontak}\n- Untuk kendala fasilitas non-darurat, buat tiket di menu **Laporan Saya**.";
        }

        // Penghuni fast-path routes (strictly exclude drafting, damage, or troubleshooting questions)
        $isNuancedOrDamage = (bool) preg_match('/draft|bocor|rusak|mati|putus|mampet|kotor|bau|berdecit|longgar|panas|dingin|macet|kenapa|kok |sudah transfer|belum masuk|belum diverif|ditolak|gagal|lupa|tolong|bagaimana jika|gimana kalau|gimana cara|darurat|penting/iu', $q);
        if ($isNuancedOrDamage) {
            return null;
        }

        if (preg_match('/\brt\b|lapor diri|permendagri|ktp/iu', $q) && mb_strlen($q) <= 80) {
            return $this->penghuniRtReply($user);
        }

        if (preg_match('/cetak kuitansi|kuitansi pdf|download kuitansi/iu', $q)) {
            return "Cara cetak kuitansi PDF:\n"
                ."- Buka menu **Tagihan & Kuitansi**\n"
                ."- Pastikan status tagihan sudah `lunas`\n"
                .'- Klik ikon **PDF / Cetak Kuitansi** di baris tagihan atau halaman detail.';
        }

        if (preg_match('/tagihan|iuran|bayar/iu', $q) && mb_strlen($q) <= 80) {
            return $this->penghuniTagihanReply($user);
        }

        if (preg_match('/cara buat laporan|cara lapor/iu', $q)) {
            return "Cara buat laporan kerusakan:\n"
                ."- Ceritakan langsung keluhanmu di chat ini untuk **Kartu Konfirmasi 1-klik**\n"
                .'- Atau buka **Laporan Saya → Buat Laporan** untuk melampirkan foto bukti.';
        }

        if (preg_match('/unit saya|kamar saya|fasilitas saya/iu', $q) && mb_strlen($q) <= 60) {
            $user->loadMissing('unit');
            $unit = $user->unit;
            if (! $unit) {
                return 'Kamu saat ini belum menempati unit tertentu. Hubungi pengelola untuk penempatan unit.';
            }

            $fasilitas = $unit->fasilitas ?: 'Belum dicantumkan';

            return "Info unit kamu:\n"
                ."- Unit: **{$unit->nama_unit}** (`{$unit->tipe}`)\n"
                .'- Iuran: **Rp '.number_format($unit->nominal_iuran, 0, ',', '.')."/bulan**\n"
                ."- Fasilitas: {$fasilitas}";
        }

        if (preg_match('/status (tiket|laporan)|progres (tiket|laporan)|laporan saya|tiket saya/iu', $q) && mb_strlen($q) <= 80) {
            $tikets = TiketLaporan::with(['riwayatPenanganans' => fn ($q) => $q->latest()->limit(1)])
                ->where('user_id', $user->id)
                ->latest()
                ->take(3)
                ->get(['id', 'judul', 'status']);

            if ($tikets->isEmpty()) {
                return 'Kamu belum memiliki laporan fasilitas saat ini.';
            }

            $lines = $tikets->map(function (TiketLaporan $t) {
                $code = '#'.str_pad((string) $t->id, 4, '0', STR_PAD_LEFT);
                $lastLog = $t->riwayatPenanganans->first();
                $logText = $lastLog ? "\n  ↳ *{$lastLog->created_at?->format('d M')}:* ".Str::limit($lastLog->catatan, 80) : '';

                return "- **{$code}** {$t->judul} — `".$this->statusLabel($t->status)."`{$logText}";
            })->implode("\n");

            return "3 laporan terbaru kamu:\n{$lines}";
        }

        return null;
    }

    /**
     * Build direct WhatsApp reminder links for Admin fast-path queries.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function buildAdminWaLinks(User $user, string $message): array
    {
        if ($user->role !== 'admin') {
            return [];
        }

        $q = mb_strtolower(trim($message));
        $links = [];

        if (preg_match('/siapa.*(belum bayar|belum lunas|menunggak|nunggak)/iu', $q)) {
            $list = TagihanIuran::with(['user:id,name,no_hp', 'unit:id,nama_unit'])
                ->where('status', '!=', 'lunas')
                ->orderBy('created_at')
                ->take(3)
                ->get();

            foreach ($list as $t) {
                $nama = $t->user->name ?? 'Penghuni';
                $unit = $t->unit->nama_unit ?? '-';
                $nominal = number_format($t->nominal, 0, ',', '.');
                $msg = "Halo {$nama}, sekadar mengingatkan tagihan iuran {$unit} periode {$t->periode} sebesar Rp {$nominal} saat ini berstatus {$this->statusLabel($t->status)}. Jika sudah transfer, silakan unggah bukti bayar di HunianHub. Terima kasih!";
                $url = $this->formatWaUrl($t->user->no_hp ?? null, $msg);
                if ($url) {
                    $links[] = [
                        'label' => 'WA '.$nama,
                        'url' => $url,
                    ];
                }
            }
        } elseif (preg_match('/penghuni|verifikasi|\brt\b|nonpermanen|ktp|overdue|lewat 24/iu', $q)) {
            $pending = User::with('unit:id,nama_unit')
                ->where('role', 'penghuni')
                ->where('status_lapor_rt', '!=', 'tercatat_rt')
                ->orderBy('created_at')
                ->take(3)
                ->get();

            foreach ($pending as $p) {
                $unit = $p->unit->nama_unit ?? 'unit Anda';
                $msg = "Halo {$p->name}, mohon segera melengkapi data wajib lapor RT/RW 1x24 jam (NIK, asal daerah, dan foto KTP) melalui menu Profil Saya di HunianHub untuk {$unit}. Terima kasih!";
                $url = $this->formatWaUrl($p->no_hp, $msg);
                if ($url) {
                    $links[] = [
                        'label' => 'WA '.$p->name,
                        'url' => $url,
                    ];
                }
            }
        }

        return $links;
    }

    /**
     * Build interactive confirmation cards for Admin actions (never auto-executed).
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminActionCards(User $user, string $message): array
    {
        if ($user->role !== 'admin') {
            return [];
        }

        $q = mb_strtolower(trim($message));
        $cards = [];

        // 1. Direct ticket progress logging card
        $cmd = $this->parseAdminRiwayatCommand($message);
        if ($cmd !== null) {
            $cards[] = [
                'type' => 'riwayat',
                'card_id' => (string) Str::uuid(),
                'tiket_id' => $cmd['tiket_id'],
                'ticket_code' => $cmd['ticket_code'],
                'judul' => $cmd['judul'],
                'unit' => $cmd['unit'],
                'status_update' => $cmd['status_update'],
                'catatan' => $cmd['catatan'],
            ];

            return $cards;
        }

        // 2. RT/RW quick verification card for residents who already completed NIK & asal_daerah
        if (preg_match('/penghuni|verifikasi|\brt\b|nonpermanen|prioritas/iu', $q)) {
            $ready = User::with('unit:id,nama_unit')
                ->where('role', 'penghuni')
                ->where('status_lapor_rt', 'menunggu_verifikasi')
                ->whereNotNull('nik')
                ->whereNotNull('asal_daerah')
                ->orderBy('updated_at')
                ->take(2)
                ->get();

            foreach ($ready as $p) {
                $cards[] = [
                    'type' => 'verify_rt',
                    'card_id' => (string) Str::uuid(),
                    'user_id' => $p->id,
                    'nama' => $p->name,
                    'unit' => $p->unit->nama_unit ?? 'Belum ada unit',
                    'asal_daerah' => $p->asal_daerah,
                    'has_ktp' => (bool) $p->foto_ktp_path,
                    'ktp_url' => $p->foto_ktp_path ? route('ktp.show', $p) : null,
                ];
            }
        }

        return $cards;
    }

    /**
     * Parse commands like:
     * "catat progres tiket #0001 proses: teknisi sedang cek"
     * "tiket 3 selesai sudah diperbaiki"
     *
     * @return array{tiket_id: int, ticket_code: string, judul: string, unit: string, status_update: string, catatan: string}|null
     */
    public function parseAdminRiwayatCommand(string $message): ?array
    {
        if (! preg_match('/tiket\s*#?0*(\d+)/iu', $message, $idMatch)) {
            return null;
        }

        if (! preg_match('/catat|progres|update|proses|selesai|pending|tindak/iu', $message)) {
            return null;
        }

        $ticketId = (int) $idMatch[1];
        $tiket = TiketLaporan::with('unit:id,nama_unit')->find($ticketId);
        if (! $tiket) {
            return null;
        }

        $q = mb_strtolower($message);
        $status = $tiket->status;
        if (str_contains($q, 'selesai')) {
            $status = 'selesai';
        } elseif (str_contains($q, 'proses') || str_contains($q, 'dikerjakan')) {
            $status = 'proses';
        } elseif (str_contains($q, 'pending')) {
            $status = 'pending';
        }

        $note = '';
        if (str_contains($message, ':')) {
            $note = trim(Str::after($message, ':'));
        }
        if ($note === '') {
            $note = $status === 'selesai'
                ? 'Kendala sudah selesai ditangani pengelola.'
                : 'Progres penanganan sedang ditindaklanjuti pengelola.';
        }

        return [
            'tiket_id' => $tiket->id,
            'ticket_code' => '#'.str_pad((string) $tiket->id, 4, '0', STR_PAD_LEFT),
            'judul' => $tiket->judul,
            'unit' => $tiket->unit->nama_unit ?? '-',
            'status_update' => $status,
            'catatan' => Str::limit($note, 500, ''),
        ];
    }

    public function buildSystemPrompt(User $user): string
    {
        $context = $user->role === 'admin'
            ? $this->adminContext()
            : $this->penghuniContext($user);

        if ($user->role === 'admin') {
            return implode("\n", [
                'Asisten "Teras" untuk Admin HunianHub. Ramah, ringkas, hanya dari data di bawah. Jangan tampilkan password atau NIK.',
                'Bisa bantu memprioritaskan tiket SLA >3 hari, overdue RT/RW >24 jam, susun pesan WA reminder iuran/RT, pengumuman perbaikan, atau catatan riwayat penanganan.',
                $context,
            ]);
        }

        return implode("\n", [
            'Asisten "Teras" HunianHub. Ramah, maks 4 poin singkat.',
            'Hanya gunakan data konteks sebagai referensi internal; JANGAN pernah menyalin/menulis ulang baris "Role:", "Unit:", "RT/RW:", atau "Kontak darurat pengelola:" ke dalam jawaban. Jangan minta/tampilkan password atau NIK.',
            'Jika user cerita kerusakan fasilitas, jawab 1 kalimat empati lalu sertakan blok JSON persis seperti ini:',
            '```json',
            '{"judul":"<singkat>","kategori":"<air|listrik|wifi|kebersihan|lainnya>","deskripsi":"<1-2 kalimat rapi>"}',
            '```',
            $context,
        ]);
    }

    public function offlineFallback(User $user, string $message): string
    {
        $fast = $this->tryFastPath($user, $message);
        if ($fast !== null) {
            return $fast;
        }

        if ($user->role === 'admin') {
            return "Mode panduan offline:\n".$this->adminSummaryReply();
        }

        $tiketAktif = TiketLaporan::where('user_id', $user->id)->whereIn('status', ['pending', 'proses'])->count();

        return "Mode hemat/offline aktif. Kamu punya **{$tiketAktif} laporan aktif**. "
            .'Coba ketik: *status lapor RT*, *tagihan belum lunas*, *cara buat laporan*, atau langsung buka menu terkait di bawah.';
    }

    /**
     * Strip raw JSON draft block from display text so chat bubbles stay clean.
     */
    public function stripDraftJsonBlock(string $reply): string
    {
        $cleaned = preg_replace('/```json\s*\{.*?\}\s*```/is', '', $reply);

        return trim((string) $cleaned);
    }

    /**
     * Resilient draft ticket extractor: supports JSON structured block first,
     * then falls back to the classic 3-line Judul/Kategori/Deskripsi format.
     *
     * @return array{judul: string, kategori: string, deskripsi: string}|null
     */
    public function extractDraftTicket(string $reply): ?array
    {
        $allowedKategori = ['air', 'listrik', 'wifi', 'kebersihan', 'lainnya'];

        // 1. Try JSON block or inline JSON object
        if (preg_match('/```json\s*(\{.*?\})\s*```/is', $reply, $m) || preg_match('/(\{"judul".*?"deskripsi".*?\})/is', $reply, $m)) {
            $decoded = json_decode($m[1], true);
            if (is_array($decoded)) {
                $judul = trim((string) ($decoded['judul'] ?? ''));
                $kategori = mb_strtolower(trim((string) ($decoded['kategori'] ?? '')));
                $deskripsi = trim((string) ($decoded['deskripsi'] ?? ''));
                if ($judul !== '' && $deskripsi !== '' && in_array($kategori, $allowedKategori, true)) {
                    return [
                        'judul' => mb_substr($judul, 0, 120),
                        'kategori' => $kategori,
                        'deskripsi' => mb_substr($deskripsi, 0, 500),
                    ];
                }
            }
        }

        // 2. Fallback: classic 3-line regex
        $judul = null;
        $kategori = null;
        $deskripsi = null;

        if (preg_match('/Judul\s*:\s*\*{0,2}(.+?)\*{0,2}\s*$/im', $reply, $m)) {
            $judul = trim($m[1], " \t\n\r\0\x0B`*");
        }
        if (preg_match('/Kategori\s*:\s*\*{0,2}`?(air|listrik|wifi|kebersihan|lainnya)`?\*{0,2}/im', $reply, $m)) {
            $kategori = mb_strtolower(trim($m[1]));
        }
        if (preg_match('/Deskripsi\s*:\s*\*{0,2}(.+?)\*{0,2}\s*$/im', $reply, $m)) {
            $deskripsi = trim($m[1], " \t\n\r\0\x0B`*");
        }

        if ($judul && $kategori && $deskripsi) {
            return [
                'judul' => mb_substr($judul, 0, 120),
                'kategori' => $kategori,
                'deskripsi' => mb_substr($deskripsi, 0, 500),
            ];
        }

        return null;
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public function suggestActions(User $user, string $message, string $reply): array
    {
        $combined = mb_strtolower($message.' '.$reply);
        $actions = [];

        if ($user->role === 'penghuni') {
            $draft = $this->extractDraftTicket($reply);
            if ($draft !== null && $user->unit_id) {
                $actions[] = [
                    'label' => 'Pakai Draft Laporan',
                    'url' => route('tickets.create', $draft),
                ];
            } elseif (preg_match('/bocor|rusak|mati|putus|kotor|bau|mampet|draft|laporan|tiket|keran|lampu|ac|wifi/i', $combined) && $user->unit_id) {
                $actions[] = ['label' => 'Buat Laporan', 'url' => route('tickets.create')];
            }
            if (preg_match('/tagihan|iuran|bayar|lunas|kuitansi|transfer/i', $combined)) {
                $actions[] = ['label' => 'Lihat Tagihan', 'url' => route('tagihan.index')];
            }
            if (preg_match('/\brt\b|lapor diri|nik|ktp|profil|permendagri/i', $combined)) {
                $actions[] = ['label' => 'Buka Profil Saya', 'url' => route('profile.edit')];
            }
        } else {
            $isFinanceQuery = (bool) preg_match('/keuangan|tagihan|iuran|tunggakan|rupiah|lunas|belum bayar/i', $combined);
            if ($isFinanceQuery) {
                $actions[] = ['label' => 'Kelola Tagihan', 'url' => route('tagihan.index')];
            }
            if (preg_match('/export|excel|xlsx|csv|pdf/i', $combined) || (! $isFinanceQuery && preg_match('/rekap/i', $combined))) {
                $actions[] = ['label' => 'Rekap PDF RT/RW', 'url' => route('admin.penghuni.pdf')];
                $actions[] = ['label' => 'Export Excel RT/RW', 'url' => route('admin.penghuni.excel')];
            }
            if (preg_match('/\brt\b|penghuni|nonpermanen|ktp|overdue/i', $combined)) {
                $actions[] = ['label' => 'Data Penghuni', 'url' => route('admin.penghuni.index')];
            }
            if (preg_match('/unit|kamar|kosong|terisi/i', $combined)) {
                $actions[] = ['label' => 'Kelola Unit', 'url' => route('units.index')];
            }
            if (! $isFinanceQuery && preg_match('/verifikasi/i', $combined)) {
                $actions[] = ['label' => 'Kelola Tagihan', 'url' => route('tagihan.index')];
            }
            if (preg_match('/tiket|laporan|penanganan|tracking|sla|prioritas/i', $combined)) {
                $actions[] = ['label' => 'Tracking Laporan', 'url' => route('penanganan.dashboard')];
            }
        }

        return array_slice($actions, 0, 2);
    }

    private function statusLabel(?string $status): string
    {
        return match ($status) {
            'tercatat_rt' => 'Tercatat RT',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'belum_lapor' => 'Belum Lapor',
            'belum_bayar' => 'Belum Bayar',
            'lunas' => 'Lunas',
            'ditolak' => 'Ditolak',
            'pending' => 'Pending',
            'proses' => 'Diproses',
            'selesai' => 'Selesai',
            default => $status ? ucwords(str_replace('_', ' ', $status)) : '-',
        };
    }

    private function penghuniRtReply(User $user): string
    {
        $statusMap = [
            'tercatat_rt' => '**Tercatat RT** (sudah tercatat di RT/RW)',
            'menunggu_verifikasi' => '**Menunggu Verifikasi** (sedang diperiksa pengelola)',
            'belum_lapor' => '**Belum Lapor** (segera lengkapi dalam 1x24 jam)',
        ];
        $statusText = $statusMap[$user->status_lapor_rt] ?? '**Belum Lapor**';
        $ktpText = $user->foto_ktp_path ? 'sudah terunggah' : 'belum terunggah';

        return "Status lapor diri RT/RW kamu:\n"
            ."- Status: {$statusText}\n"
            ."- Foto KTP: **{$ktpText}**\n"
            .'- Kelola data di menu **Profil Saya**.';
    }

    private function penghuniTagihanReply(User $user): string
    {
        $belumList = TagihanIuran::where('user_id', $user->id)
            ->where('status', '!=', 'lunas')
            ->get(['periode', 'nominal', 'status']);
        $lunasCount = TagihanIuran::where('user_id', $user->id)->where('status', 'lunas')->count();

        if ($belumList->isEmpty()) {
            return "Mantap! Tidak ada tagihan belum lunas (**{$lunasCount} tagihan** sudah lunas).";
        }

        $lines = $belumList->map(
            fn ($t) => "- {$t->periode}: **Rp ".number_format($t->nominal, 0, ',', '.').'** (`'.$this->statusLabel($t->status).'`)'
        )->implode("\n");

        return "Tagihan belum lunas:\n{$lines}\n- Total tagihan lunas: **{$lunasCount}**";
    }

    private function adminSummaryReply(): string
    {
        $unitKosong = Unit::where('status', 'kosong')->count();
        $pendingRt = User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count();
        $tiketAktif = TiketLaporan::whereIn('status', ['pending', 'proses'])->count();
        $iuranVerif = TagihanIuran::where('status', 'menunggu_verifikasi')->count();

        return "Ringkasan operasional hari ini:\n"
            ."- Unit kosong: **{$unitKosong}**\n"
            ."- Antrean verifikasi RT/RW: **{$pendingRt}** penghuni\n"
            ."- Tiket aktif: **{$tiketAktif}**\n"
            ."- Tagihan perlu verifikasi: **{$iuranVerif}**";
    }

    private function adminPriorityReply(): string
    {
        $lines = [];

        $tiketTelat = TiketLaporan::with('unit:id,nama_unit')
            ->whereIn('status', ['pending', 'proses'])
            ->where('created_at', '<=', now()->subDays(3))
            ->orderBy('created_at')
            ->take(3)
            ->get();

        foreach ($tiketTelat as $t) {
            $code = '#'.str_pad((string) $t->id, 4, '0', STR_PAD_LEFT);
            $hari = (int) $t->created_at?->diffInDays(now());
            $lines[] = "- **Tiket SLA:** {$code} {$t->judul} (".($t->unit->nama_unit ?? '-').") — `{$hari} hari`";
        }

        $overdueRt = User::with('unit:id,nama_unit')
            ->where('role', 'penghuni')
            ->where('status_lapor_rt', 'belum_lapor')
            ->where('created_at', '<=', now()->subDay())
            ->orderBy('created_at')
            ->take(3)
            ->get();

        foreach ($overdueRt as $p) {
            $lines[] = "- **Overdue RT:** {$p->name} (".($p->unit->nama_unit ?? 'Tanpa unit').') — `>24 jam`';
        }

        $iuranVerif = TagihanIuran::with(['user:id,name', 'unit:id,nama_unit'])
            ->where('status', 'menunggu_verifikasi')
            ->orderBy('updated_at')
            ->take(3)
            ->get();

        foreach ($iuranVerif as $i) {
            $lines[] = '- **Verif Iuran:** '.($i->user->name ?? '-').' ('.($i->unit->nama_unit ?? '-').") — {$i->periode}";
        }

        if (empty($lines)) {
            return 'Tidak ada antrean mendesak (SLA >3 hari, overdue RT >24 jam, atau verifikasi iuran). Semua aman!';
        }

        return "Daftar prioritas yang perlu diurus duluan:\n".implode("\n", $lines);
    }

    private function penghuniContext(User $user): string
    {
        $user->loadMissing('unit');
        $unit = $user->unit;

        $tikets = TiketLaporan::with(['riwayatPenanganans' => fn ($q) => $q->latest()->limit(1)])
            ->where('user_id', $user->id)
            ->latest()
            ->take(3)
            ->get(['id', 'judul', 'kategori', 'status']);

        $tiketText = $tikets->isEmpty()
            ? '-'
            : $tikets->map(function (TiketLaporan $t) {
                $code = '#'.str_pad((string) $t->id, 4, '0', STR_PAD_LEFT);
                $last = $t->riwayatPenanganans->first();
                $note = $last ? ' | log terakhir: '.Str::limit($last->catatan, 60).' ('.$last->created_at?->format('d/m').')' : '';

                return "{$code} {$t->judul} ({$t->kategori}:{$t->status}{$note})";
            })->implode('; ');

        $tagihanBelum = TagihanIuran::where('user_id', $user->id)
            ->where('status', '!=', 'lunas')
            ->get(['periode', 'nominal', 'status'])
            ->map(fn ($t) => "{$t->periode} Rp".number_format($t->nominal, 0, ',', '.')."({$t->status})")
            ->implode('; ') ?: 'nihil';

        $admin = User::where('role', 'admin')->first(['name', 'no_hp']);
        $kontakAdmin = $admin?->no_hp ? "{$admin->name} ({$admin->no_hp})" : 'pengelola';

        return implode("\n", [
            "Role: penghuni | Nama: {$user->name}",
            'Unit: '.($unit ? "{$unit->nama_unit} ({$unit->tipe})" : 'belum ada'),
            "RT/RW: {$user->status_lapor_rt} | KTP: ".($user->foto_ktp_path ? 'ada' : 'belum'),
            "Tiket: {$tiketText}",
            "Tagihan belum lunas: {$tagihanBelum}",
            "Kontak darurat pengelola: {$kontakAdmin}",
        ]);
    }

    private function adminContext(): string
    {
        $lunasSum = (int) TagihanIuran::where('status', 'lunas')->sum('nominal');
        $tunggakanSum = (int) TagihanIuran::where('status', '!=', 'lunas')->sum('nominal');

        $unitKosong = Unit::where('status', 'kosong')->orderBy('nama_unit')->pluck('nama_unit')->take(5)->implode(', ') ?: 'nihil';

        $rtPending = User::with('unit:id,nama_unit')
            ->where('role', 'penghuni')
            ->where('status_lapor_rt', '!=', 'tercatat_rt')
            ->orderBy('created_at')
            ->take(5)
            ->get()
            ->map(fn (User $u) => "{$u->name} (".($u->unit->nama_unit ?? '-').":{$u->status_lapor_rt}".($u->isOverdueLaporRt() ? ' OVERDUE' : '').')')
            ->implode('; ') ?: 'nihil';

        $tiketAktif = TiketLaporan::with('unit:id,nama_unit')
            ->whereIn('status', ['pending', 'proses'])
            ->orderBy('created_at')
            ->take(5)
            ->get()
            ->map(function (TiketLaporan $t) {
                $code = '#'.str_pad((string) $t->id, 4, '0', STR_PAD_LEFT);
                $late = $t->created_at?->lte(now()->subDays(3)) ? ' SLA>3hr' : '';

                return "{$code} {$t->judul} (".($t->unit->nama_unit ?? '-').":{$t->status}{$late})";
            })
            ->implode('; ') ?: 'nihil';

        $tagihanBelum = TagihanIuran::with(['user:id,name', 'unit:id,nama_unit'])
            ->where('status', '!=', 'lunas')
            ->orderBy('created_at')
            ->take(5)
            ->get()
            ->map(fn (TagihanIuran $t) => ($t->user->name ?? '-').' ('.($t->unit->nama_unit ?? '-').") {$t->periode} Rp".number_format($t->nominal, 0, ',', '.')."({$t->status})")
            ->implode('; ') ?: 'nihil';

        return implode("\n", [
            'Role: admin',
            'Unit kosong ('.Unit::where('status', 'kosong')->count().'/'.Unit::count()."): {$unitKosong}",
            "Antrean RT/RW: {$rtPending}",
            "Tiket aktif terlama: {$tiketAktif}",
            "Tagihan belum lunas: {$tagihanBelum}",
            'Keuangan: masuk Rp'.number_format($lunasSum, 0, ',', '.').' | tunggakan Rp'.number_format($tunggakanSum, 0, ',', '.'),
        ]);
    }
}
