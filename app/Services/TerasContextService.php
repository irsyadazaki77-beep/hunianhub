<?php

namespace App\Services;

use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;

class TerasContextService
{
    public function buildSystemPrompt(User $user): string
    {
        $context = $user->role === 'admin'
            ? $this->adminContext()
            : $this->penghuniContext($user);

        return implode("\n", [
            'Kamu adalah "Teras", asisten virtual resmi HunianHub (platform manajemen hunian & pelaporan fasilitas, SDG 11, dan wajib lapor penduduk nonpermanen Permendagri No. 74 Tahun 2022).',
            'Gaya bahasa: Bahasa Indonesia ramah, hangat seperti mengobrol di teras rumah, ringkas, jelas, dan langsung ke inti.',
            'Aturan penting:',
            '- Hanya jawab berdasarkan data konteks di bawah dan panduan HunianHub. Jangan mengarang angka, nama, atau status.',
            '- Jaga privasi: jangan pernah meminta atau menampilkan password, token, atau NIK lengkap.',
            '- Jika penghuni menceritakan kerusakan fasilitas (air, listrik, wifi, kebersihan, lainnya), bantu susun draft laporan singkat berisi: **Judul**, **Kategori** (pilih salah satu: air, listrik, wifi, kebersihan, lainnya), dan **Deskripsi** rapi, lalu arahkan ke menu Laporan Saya (/tickets/create).',
            '- Gunakan poin singkat bila perlu agar mudah dibaca di jendela chat.',
            '',
            '=== KONTEKS AKUN SAAT INI ===',
            $context,
        ]);
    }

    public function offlineFallback(User $user, string $message): string
    {
        $q = mb_strtolower($message);

        if ($user->role === 'admin') {
            $pendingRt = User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count();
            $tiketAktif = TiketLaporan::whereIn('status', ['pending', 'proses'])->count();
            $unitKosong = Unit::where('status', 'kosong')->count();
            $iuranVerif = TagihanIuran::where('status', 'menunggu_verifikasi')->count();

            return "Mode panduan offline aktif. Ringkasan cepat hari ini:\n"
                ."- Unit kosong: **{$unitKosong}**\n"
                ."- Antrean verifikasi RT/RW: **{$pendingRt}** penghuni\n"
                ."- Tiket laporan aktif: **{$tiketAktif}**\n"
                ."- Tagihan menunggu verifikasi: **{$iuranVerif}**";
        }

        if (str_contains($q, 'rt') || str_contains($q, 'lapor diri') || str_contains($q, 'ktp')) {
            $statusMap = [
                'tercatat_rt' => 'sudah Tercatat di RT/RW',
                'menunggu_verifikasi' => 'sedang Menunggu Verifikasi Pengelola',
                'belum_lapor' => 'Belum Lapor Diri (segera lengkapi NIK & asal daerah di menu Profil Saya dalam 1x24 jam)',
            ];
            $statusText = $statusMap[$user->status_lapor_rt] ?? 'Belum Lapor Diri';

            return "Status lapor diri RT/RW kamu saat ini: **{$statusText}**. Kamu bisa memperbarui data atau mengunggah foto KTP di menu **Profil Saya**.";
        }

        if (str_contains($q, 'tagihan') || str_contains($q, 'iuran') || str_contains($q, 'bayar') || str_contains($q, 'kuitansi')) {
            $belum = TagihanIuran::where('user_id', $user->id)->where('status', '!=', 'lunas')->count();
            $lunas = TagihanIuran::where('user_id', $user->id)->where('status', 'lunas')->count();

            return "Kamu memiliki **{$belum} tagihan belum lunas** dan **{$lunas} tagihan lunas**. Buka menu **Tagihan & Kuitansi** untuk unggah bukti bayar atau unduh PDF kuitansi.";
        }

        $tiketAktif = TiketLaporan::where('user_id', $user->id)->whereIn('status', ['pending', 'proses'])->count();

        return "Halo **{$user->name}**! Teras sedang dalam mode panduan offline. Saat ini kamu punya **{$tiketAktif} laporan aktif**. "
            .'Kamu bisa tanyakan status lapor RT/RW, tagihan iuran, atau langsung buka menu **Laporan Saya** untuk membuat laporan kerusakan.';
    }

    /**
     * @return array<int, array{label: string, url: string}>
     */
    public function suggestActions(User $user, string $message, string $reply): array
    {
        $combined = mb_strtolower($message.' '.$reply);
        $actions = [];

        if ($user->role === 'penghuni') {
            if (preg_match('/bocor|rusak|mati|putus|kotor|bau|mampet|draft|laporan|tiket|keran|lampu|ac|wifi/i', $combined)) {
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

    private function penghuniContext(User $user): string
    {
        $user->loadMissing('unit');
        $unit = $user->unit;

        $tikets = TiketLaporan::where('user_id', $user->id)
            ->latest()
            ->take(3)
            ->get(['judul', 'kategori', 'status']);

        $tiketText = $tikets->isEmpty()
            ? 'Belum ada laporan fasilitas.'
            : $tikets->map(fn ($t) => "- {$t->judul} ({$t->kategori}, status: {$t->status})")->implode("\n");

        $tagihanBelum = TagihanIuran::where('user_id', $user->id)->where('status', '!=', 'lunas')->get(['periode', 'nominal', 'status']);
        $tagihanLunas = TagihanIuran::where('user_id', $user->id)->where('status', 'lunas')->count();

        $tagihanText = $tagihanBelum->isEmpty()
            ? "Tidak ada tagihan belum lunas ({$tagihanLunas} tagihan lunas)."
            : $tagihanBelum->map(fn ($t) => "- {$t->periode}: Rp ".number_format($t->nominal, 0, ',', '.')." ({$t->status})")->implode("\n");

        $overdue = $user->isOverdueLaporRt() ? ' (MELEWATI 1x24 JAM)' : '';

        return implode("\n", [
            'Peran: Penghuni',
            "Nama: {$user->name}",
            'Unit: '.($unit ? "{$unit->nama_unit} ({$unit->tipe}, iuran Rp ".number_format($unit->nominal_iuran, 0, ',', '.').'/bulan)' : 'Belum menempati unit'),
            'Fasilitas unit: '.($unit && $unit->fasilitas ? $unit->fasilitas : '-'),
            "Status Lapor RT/RW (Permendagri 74/2022): {$user->status_lapor_rt}{$overdue}",
            'Foto KTP terunggah: '.($user->foto_ktp_path ? 'Ya' : 'Belum'),
            "Tanggal masuk: ".($user->tanggal_masuk?->format('d M Y') ?? '-'),
            'Estimasi selesai: '.($user->estimasi_selesai?->format('d M Y') ?? '-'),
            '3 Laporan Fasilitas Terbaru:',
            $tiketText,
            "Tagihan Belum Lunas (total lunas: {$tagihanLunas}):",
            $tagihanText,
        ]);
    }

    private function adminContext(): string
    {
        $unitsTotal = Unit::count();
        $unitsKosong = Unit::where('status', 'kosong')->count();
        $unitsTerisi = Unit::where('status', 'terisi')->count();
        $penghuniTotal = User::where('role', 'penghuni')->count();
        $penghuniMenunggu = User::where('role', 'penghuni')->where('status_lapor_rt', 'menunggu_verifikasi')->count();
        $penghuniBelum = User::where('role', 'penghuni')->where('status_lapor_rt', 'belum_lapor')->count();
        $tiketPending = TiketLaporan::where('status', 'pending')->count();
        $tiketProses = TiketLaporan::where('status', 'proses')->count();
        $tiketSelesai = TiketLaporan::where('status', 'selesai')->count();
        $iuranVerif = TagihanIuran::where('status', 'menunggu_verifikasi')->count();
        $iuranBelum = TagihanIuran::where('status', 'belum_bayar')->count();

        return implode("\n", [
            'Peran: Admin / Pengelola',
            "Unit: total {$unitsTotal} ({$unitsTerisi} terisi, {$unitsKosong} kosong)",
            "Penghuni nonpermanen: total {$penghuniTotal} ({$penghuniMenunggu} menunggu verifikasi RT/RW, {$penghuniBelum} belum lapor diri)",
            "Tiket laporan: {$tiketPending} pending, {$tiketProses} diproses, {$tiketSelesai} selesai",
            "Tagihan iuran: {$iuranVerif} menunggu verifikasi, {$iuranBelum} belum bayar",
        ]);
    }
}
