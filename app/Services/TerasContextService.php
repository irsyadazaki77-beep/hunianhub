<?php

namespace App\Services;

use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;

class TerasContextService
{
    /**
     * 0-token hybrid fast path for greetings, FAQs, and live DB status lookups.
     * Returns null when the question genuinely needs the LLM.
     */
    public function tryFastPath(User $user, string $message): ?string
    {
        $q = mb_strtolower(trim($message));

        // Greetings / thanks
        if (preg_match('/^(halo|hai|hi|hey|selamat (pagi|siang|sore|malam)|p|assalamualaikum)\b[!.? ]*$/iu', $q)) {
            $firstName = strtok($user->name, ' ') ?: $user->name;

            return "Halo **{$firstName}**! Ada yang bisa **Teras** bantu? Kamu bisa cek status lapor RT/RW, tagihan iuran, atau cerita keluhan fasilitas biar Teras bantu susunkan draft laporan.";
        }

        if (preg_match('/^(makasih|terima kasih|thanks|thank you|oke|ok|siap)\b[!.? ]*$/iu', $q)) {
            return 'Sama-sama! Kalau ada kendala fasilitas atau butuh bantuan lagi, panggil **Teras** kapan saja ya.';
        }

        if ($user->role === 'admin') {
            if (preg_match('/ringkasan|kondisi|hari ini|statistik|dashboard/iu', $q)) {
                return $this->adminSummaryReply();
            }
            if (preg_match('/penghuni|verifikasi|\brt\b|nonpermanen|ktp/iu', $q)) {
                $menunggu = User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count();
                $belum = User::where('role', 'penghuni')->where('status_lapor_rt', 'belum_lapor')->count();
                $tercatat = User::where('role', 'penghuni')->where('status_lapor_rt', 'tercatat_rt')->count();

                return "Status pendataan RT/RW saat ini:\n"
                    ."- Tercatat RT/RW: **{$tercatat}** penghuni\n"
                    ."- Menunggu verifikasi: **{$menunggu}** penghuni\n"
                    ."- Belum lapor diri: **{$belum}** penghuni";
            }
            if (preg_match('/tiket|laporan|aktif|pending/iu', $q)) {
                $pending = TiketLaporan::where('status', 'pending')->count();
                $proses = TiketLaporan::where('status', 'proses')->count();
                $selesai = TiketLaporan::where('status', 'selesai')->count();

                return "Rekap tiket laporan saat ini:\n"
                    ."- Pending: **{$pending}**\n"
                    ."- Diproses: **{$proses}**\n"
                    ."- Selesai: **{$selesai}**";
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
                .'- Klik ikon **PDF / Cetak Kuitansi** di baris tagihan tersebut.';
        }

        if (preg_match('/tagihan|iuran|bayar/iu', $q) && mb_strlen($q) <= 80) {
            return $this->penghuniTagihanReply($user);
        }

        if (preg_match('/cara buat laporan|cara lapor/iu', $q)) {
            return "Cara buat laporan kerusakan:\n"
                ."- Buka menu **Laporan Saya** → klik **Buat Laporan**\n"
                ."- Pilih kategori (`air`, `listrik`, `wifi`, `kebersihan`, `lainnya`)\n"
                .'- Isi judul, deskripsi, dan foto bukti opsional, lalu kirim.';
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

        if (preg_match('/status (tiket|laporan)|laporan saya|tiket saya/iu', $q) && mb_strlen($q) <= 70) {
            $tikets = TiketLaporan::where('user_id', $user->id)->latest()->take(3)->get(['judul', 'status']);
            if ($tikets->isEmpty()) {
                return 'Kamu belum memiliki laporan fasilitas saat ini.';
            }
            $lines = $tikets->map(fn ($t) => "- {$t->judul} — `{$t->status}`")->implode("\n");

            return "3 laporan terbaru kamu:\n{$lines}";
        }

        return null;
    }

    public function buildSystemPrompt(User $user): string
    {
        $context = $user->role === 'admin'
            ? $this->adminContext()
            : $this->penghuniContext($user);

        return implode("\n", [
            'Asisten "Teras" HunianHub. Ramah, maks 4 poin singkat, hanya dari data di bawah. Jangan minta/tampilkan password atau NIK.',
            'Jika user cerita kerusakan, tulis persis:',
            'Judul: <singkat>',
            'Kategori: <air|listrik|wifi|kebersihan|lainnya>',
            'Deskripsi: <1-2 kalimat>',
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
     * @return array{judul: string, kategori: string, deskripsi: string}|null
     */
    public function extractDraftTicket(string $reply): ?array
    {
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
            if (preg_match('/\brt\b|penghuni|verifikasi|nonpermanen|ktp/i', $combined)) {
                $actions[] = ['label' => 'Data Penghuni', 'url' => route('admin.penghuni.index')];
            }
            if (preg_match('/unit|kamar|kosong|terisi/i', $combined)) {
                $actions[] = ['label' => 'Kelola Unit', 'url' => route('units.index')];
            }
            if (preg_match('/tagihan|iuran|verifikasi/i', $combined)) {
                $actions[] = ['label' => 'Kelola Tagihan', 'url' => route('tagihan.index')];
            }
            if (preg_match('/tiket|laporan|penanganan|tracking/i', $combined)) {
                $actions[] = ['label' => 'Tracking Laporan', 'url' => route('penanganan.dashboard')];
            }
        }

        return array_slice($actions, 0, 2);
    }

    private function penghuniRtReply(User $user): string
    {
        $statusMap = [
            'tercatat_rt' => '`tercatat_rt` (sudah tercatat di RT/RW)',
            'menunggu_verifikasi' => '`menunggu_verifikasi` (sedang diperiksa pengelola)',
            'belum_lapor' => '`belum_lapor` (segera lengkapi dalam 1x24 jam)',
        ];
        $statusText = $statusMap[$user->status_lapor_rt] ?? '`belum_lapor`';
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
            fn ($t) => "- {$t->periode}: **Rp ".number_format($t->nominal, 0, ',', '.')."** (`{$t->status}`)"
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

    private function penghuniContext(User $user): string
    {
        $user->loadMissing('unit');
        $unit = $user->unit;

        $tikets = TiketLaporan::where('user_id', $user->id)
            ->latest()
            ->take(3)
            ->get(['judul', 'kategori', 'status']);

        $tiketText = $tikets->isEmpty()
            ? '-'
            : $tikets->map(fn ($t) => "{$t->judul} ({$t->kategori}:{$t->status})")->implode('; ');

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
        return implode("\n", [
            'Role: admin',
            'Unit kosong: '.Unit::where('status', 'kosong')->count().'/'.Unit::count(),
            'RT menunggu: '.User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count(),
            'Tiket aktif: '.TiketLaporan::whereIn('status', ['pending', 'proses'])->count(),
            'Iuran verif: '.TagihanIuran::where('status', 'menunggu_verifikasi')->count(),
        ]);
    }
}
