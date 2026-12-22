<?php

namespace App\Services;

use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;

use Illuminate\Support\Facades\Cache;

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
            $isAdminCopywriting = (bool) preg_match('/draft|buatkan|tulis(kan)?|pesan wa|whatsapp|pengumuman|catatan penanganan|rapikan/iu', $q);
            if ($isAdminCopywriting) {
                return null;
            }

            if (preg_match('/token|pemakaian ai|penggunaan ai|biaya ai/iu', $q)) {
                $today = now()->toDateString();
                $totalTokens = (int) Cache::get("teras_tokens_today:{$today}", 0);
                $totalCalls = (int) Cache::get("teras_calls_today:{$today}", 0);

                return "Statistik pemakaian AI Teras hari ini:\n"
                    ."- Panggilan AI: **{$totalCalls} kali**\n"
                    ."- Total token terpakai: **".number_format($totalTokens, 0, ',', '.').' token**';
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
                $list = TagihanIuran::with(['user:id,name', 'unit:id,nama_unit'])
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

                return "Tagihan belum lunas (maks 5):\n{$lines}";
            }

            if (preg_match('/ringkasan|kondisi|hari ini|statistik|dashboard/iu', $q)) {
                return $this->adminSummaryReply();
            }

            if (preg_match('/penghuni|verifikasi|\brt\b|nonpermanen|ktp|overdue|lewat 24/iu', $q)) {
                $pending = User::with('unit:id,nama_unit')
                    ->where('role', 'penghuni')
                    ->where('status_lapor_rt', '!=', 'tercatat_rt')
                    ->orderBy('name')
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
                $lines = $aktif->map(
                    fn ($t) => "- {$t->judul} (".($t->unit->nama_unit ?? '-').') — `'.$this->statusLabel($t->status).'`'
                )->implode("\n");

                return "Tiket aktif terlama (Selesai: **{$selesai}**):\n{$lines}";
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

            if (preg_match('/rekap|export|csv|pdf/iu', $q)) {
                return 'Gunakan tombol cepat di bawah untuk langsung mengunduh **Rekap Penduduk Nonpermanen RT/RW** dalam format **PDF** atau **CSV**.';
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
            $lines = $tikets->map(fn ($t) => "- {$t->judul} — `".$this->statusLabel($t->status).'`')->implode("\n");

            return "3 laporan terbaru kamu:\n{$lines}";
        }

        return null;
    }

    public function buildSystemPrompt(User $user): string
    {
        $context = $user->role === 'admin'
            ? $this->adminContext()
            : $this->penghuniContext($user);

        if ($user->role === 'admin') {
            return implode("\n", [
                'Asisten "Teras" untuk Admin HunianHub. Ramah, ringkas, hanya dari data di bawah. Jangan tampilkan password atau NIK.',
                'Bisa bantu susun pesan WA reminder iuran/RT, pengumuman perbaikan, atau catatan riwayat penanganan yang profesional.',
                $context,
            ]);
        }

        return implode("\n", [
            'Asisten "Teras" HunianHub. Ramah, maks 4 poin singkat.',
            'Hanya gunakan data konteks sebagai referensi internal; JANGAN pernah menyalin/menulis ulang baris "Role:", "Unit:", "RT/RW:", atau "Kontak darurat pengelola:" ke dalam jawaban. Jangan minta/tampilkan password atau NIK.',
            'Jika user cerita kerusakan fasilitas, tulis draft persis 3 baris ini saja:',
            'Judul: <singkat>',
            'Kategori: <air|listrik|wifi|kebersihan|lainnya>',
            'Deskripsi: <1-2 kalimat rapi>',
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
            $isFinanceQuery = (bool) preg_match('/keuangan|tagihan|iuran|tunggakan|rupiah|lunas|belum bayar/i', $combined);
            if ($isFinanceQuery) {
                $actions[] = ['label' => 'Kelola Tagihan', 'url' => route('tagihan.index')];
            }
            if (preg_match('/export|csv|pdf/i', $combined) || (! $isFinanceQuery && preg_match('/rekap/i', $combined))) {
                $actions[] = ['label' => 'Rekap PDF RT/RW', 'url' => route('admin.penghuni.pdf')];
                $actions[] = ['label' => 'Export CSV', 'url' => route('admin.penghuni.csv')];
            }
            if (preg_match('/\brt\b|penghuni|nonpermanen|ktp/i', $combined)) {
                $actions[] = ['label' => 'Data Penghuni', 'url' => route('admin.penghuni.index')];
            }
            if (preg_match('/unit|kamar|kosong|terisi/i', $combined)) {
                $actions[] = ['label' => 'Kelola Unit', 'url' => route('units.index')];
            }
            if (! $isFinanceQuery && preg_match('/verifikasi/i', $combined)) {
                $actions[] = ['label' => 'Kelola Tagihan', 'url' => route('tagihan.index')];
            }
            if (preg_match('/tiket|laporan|penanganan|tracking/i', $combined)) {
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
        $lunasSum = (int) TagihanIuran::where('status', 'lunas')->sum('nominal');
        $tunggakanSum = (int) TagihanIuran::where('status', '!=', 'lunas')->sum('nominal');

        return implode("\n", [
            'Role: admin',
            'Unit kosong: '.Unit::where('status', 'kosong')->count().'/'.Unit::count(),
            'RT menunggu: '.User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count(),
            'Tiket aktif: '.TiketLaporan::whereIn('status', ['pending', 'proses'])->count(),
            'Iuran verif: '.TagihanIuran::where('status', 'menunggu_verifikasi')->count(),
            'Keuangan: masuk Rp'.number_format($lunasSum, 0, ',', '.').' | tunggakan Rp'.number_format($tunggakanSum, 0, ',', '.'),
        ]);
    }
}
