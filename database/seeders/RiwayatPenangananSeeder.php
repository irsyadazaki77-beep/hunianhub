<?php

namespace Database\Seeders;

use App\Models\RiwayatPenanganan;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class RiwayatPenangananSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        $penghuniList = User::query()->where('role', 'penghuni')->get();
        $units = Unit::all();

        if (! $admin || $penghuniList->isEmpty() || $units->isEmpty()) {
            return;
        }

        // Tambahkan riwayat untuk tiket yang sudah berstatus 'proses' dari DatabaseSeeder
        $tiketProses = TiketLaporan::query()->where('status', 'proses')->first();
        if ($tiketProses && $tiketProses->riwayatPenanganans()->count() === 0) {
            RiwayatPenanganan::create([
                'tiket_laporan_id' => $tiketProses->id,
                'admin_id' => $admin->id,
                'status_update' => 'proses',
                'catatan' => 'Teknisi jaringan sedang mengecek router dan access point di lantai 2.',
                'created_at' => now()->subHours(5),
                'updated_at' => now()->subHours(5),
            ]);
        }

        // Buat beberapa tiket tambahan (termasuk tiket selesai untuk metrik rata-rata waktu selesai)
        $sampel = [
            [
                'judul' => 'Lampu teras depan berkedip',
                'kategori' => 'listrik',
                'deskripsi' => 'Lampu LED di teras depan sering berkedip saat malam hari.',
                'status' => 'selesai',
                'created_at' => now()->subDays(4)->subHours(6),
                'steps' => [
                    ['status' => 'proses', 'catatan' => 'Pengecekan kabel dan fitting lampu teras.', 'offset_hours' => 3],
                    ['status' => 'selesai', 'catatan' => 'Bohlam LED dan fitting telah diganti dengan unit baru.', 'offset_hours' => 6],
                ],
            ],
            [
                'judul' => 'Saluran pembuangan wastafel tersumbat',
                'kategori' => 'air',
                'deskripsi' => 'Air di wastafel dapur menggenang dan lambat surut.',
                'status' => 'selesai',
                'created_at' => now()->subDays(2)->subHours(18),
                'steps' => [
                    ['status' => 'proses', 'catatan' => 'Pembongkaran pipa siphon dan pembersihan kerak.', 'offset_hours' => 4],
                    ['status' => 'selesai', 'catatan' => 'Saluran sudah dibersihkan dan aliran air kembali lancar.', 'offset_hours' => 14],
                ],
            ],
            [
                'judul' => 'Area parkir belum disapu',
                'kategori' => 'kebersihan',
                'deskripsi' => 'Banyak daun kering menumpuk di area parkir motor.',
                'status' => 'selesai',
                'created_at' => now()->subDays(1)->subHours(10),
                'steps' => [
                    ['status' => 'selesai', 'catatan' => 'Petugas kebersihan sudah menyapu dan merapikan area parkir.', 'offset_hours' => 3],
                ],
            ],
            [
                'judul' => 'Engsel pintu kamar berdecit keras',
                'kategori' => 'lainnya',
                'deskripsi' => 'Pintu utama kamar berbunyi keras saat dibuka tutup.',
                'status' => 'pending',
                'created_at' => now()->subHours(8),
                'steps' => [],
            ],
            [
                'judul' => 'Router Wi-Fi lantai 1 tidak memancarkan sinyal',
                'kategori' => 'wifi',
                'deskripsi' => 'SSID lantai 1 hilang sejak pagi dan tidak bisa diakses penghuni.',
                'status' => 'selesai',
                'created_at' => now()->subDays(5)->subHours(4),
                'steps' => [
                    ['status' => 'proses', 'catatan' => 'Reset perangkat router dan pengecekan adaptor listrik.', 'offset_hours' => 1],
                    ['status' => 'selesai', 'catatan' => 'Adaptor rusak sudah diganti, sinyal Wi-Fi kembali stabil.', 'offset_hours' => 3],
                ],
            ],
            [
                'judul' => 'Stop kontak dekat meja belajar longgar',
                'kategori' => 'listrik',
                'deskripsi' => 'Steker charger sering lepas dan menimbulkan percikan kecil.',
                'status' => 'proses',
                'created_at' => now()->subDays(1)->subHours(5),
                'steps' => [
                    ['status' => 'proses', 'catatan' => 'Teknisi listrik sedang membongkar dan mengganti rumah stop kontak.', 'offset_hours' => 2],
                ],
            ],
            [
                'judul' => 'Pompa air tandon berbunyi berisik',
                'kategori' => 'air',
                'deskripsi' => 'Suara mesin pompa sangat bising saat mengisi tandon malam hari.',
                'status' => 'selesai',
                'created_at' => now()->subDays(6)->subHours(12),
                'steps' => [
                    ['status' => 'proses', 'catatan' => 'Pemeriksaan bearing dan dudukan karet mesin pompa.', 'offset_hours' => 5],
                    ['status' => 'selesai', 'catatan' => 'Bantalan karet dipasang ulang dan bearing dilumasi, suara normal.', 'offset_hours' => 9],
                ],
            ],
            [
                'judul' => 'Tempat sampah bersama penuh dan bau',
                'kategori' => 'kebersihan',
                'deskripsi' => 'Tong sampah di depan lorong A sudah meluber sejak kemarin.',
                'status' => 'pending',
                'created_at' => now()->subHours(4),
                'steps' => [],
            ],
            [
                'judul' => 'MCB kamar sering turun saat menyalakan AC',
                'kategori' => 'listrik',
                'deskripsi' => 'Listrik kamar padam otomatis setiap AC dinyalakan bersamaan dengan dispenser.',
                'status' => 'selesai',
                'created_at' => now()->subDays(3)->subHours(9),
                'steps' => [
                    ['status' => 'proses', 'catatan' => 'Pengukuran beban ampere pada jalur MCB kamar.', 'offset_hours' => 2],
                    ['status' => 'selesai', 'catatan' => 'MCB lemah diganti unit baru sesuai kapasitas daya kamar.', 'offset_hours' => 5],
                ],
            ],
            [
                'judul' => 'Kecepatan internet turun drastis saat jam kerja',
                'kategori' => 'wifi',
                'deskripsi' => 'Bandwidth drop di bawah 2 Mbps setiap pukul 09.00-12.00.',
                'status' => 'proses',
                'created_at' => now()->subHours(16),
                'steps' => [
                    ['status' => 'proses', 'catatan' => 'Koordinasi dengan ISP dan pengecekan bandwidth limiter.', 'offset_hours' => 4],
                ],
            ],
            [
                'judul' => 'Pipa bawah wastafel kamar mandi merembes',
                'kategori' => 'air',
                'deskripsi' => 'Lantai kamar mandi selalu basah karena sambungan pipa menetes.',
                'status' => 'pending',
                'created_at' => now()->subHours(6),
                'steps' => [],
            ],
            [
                'judul' => 'Gembok pagar samping macet',
                'kategori' => 'lainnya',
                'deskripsi' => 'Kunci pagar samping susah diputar saat hujan.',
                'status' => 'selesai',
                'created_at' => now()->subDays(2)->subHours(7),
                'steps' => [
                    ['status' => 'selesai', 'catatan' => 'Gembok dibersihkan, diberi pelumas, dan cadangan kunci diuji.', 'offset_hours' => 2],
                ],
            ],
        ];

        foreach ($sampel as $idx => $item) {
            $penghuni = $penghuniList[$idx % $penghuniList->count()];
            $unitId = $penghuni->unit_id ?? $units->first()->id;

            $tiket = TiketLaporan::query()->firstOrCreate(
                ['judul' => $item['judul'], 'user_id' => $penghuni->id],
                [
                    'unit_id' => $unitId,
                    'kategori' => $item['kategori'],
                    'deskripsi' => $item['deskripsi'],
                    'status' => $item['status'],
                    'created_at' => $item['created_at'],
                    'updated_at' => $item['created_at'],
                ]
            );

            if ($tiket->riwayatPenanganans()->count() === 0) {
                foreach ($item['steps'] as $step) {
                    $timestamp = $item['created_at']->copy()->addHours($step['offset_hours']);
                    RiwayatPenanganan::create([
                        'tiket_laporan_id' => $tiket->id,
                        'admin_id' => $admin->id,
                        'status_update' => $step['status'],
                        'catatan' => $step['catatan'],
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                }

                if (! empty($item['steps'])) {
                    $lastStep = end($item['steps']);
                    $tiket->forceFill([
                        'updated_at' => $item['created_at']->copy()->addHours($lastStep['offset_hours']),
                    ])->saveQuietly();
                }
            }
        }
    }
}
