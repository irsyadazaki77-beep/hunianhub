<?php

namespace Database\Seeders;

use App\Models\RiwayatHunian;
use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $unit1 = Unit::create([
            'nama_unit' => 'Kamar A-01',
            'tipe' => 'kamar',
            'nominal_iuran' => 850000,
            'status' => 'terisi',
            'luas_m2' => 16,
            'kapasitas' => 1,
            'fasilitas' => 'AC, Wi-Fi, Kamar Mandi Dalam, Kasur Springbed',
        ]);

        $unit2 = Unit::create([
            'nama_unit' => 'Kamar A-02',
            'tipe' => 'kamar',
            'nominal_iuran' => 850000,
            'status' => 'terisi',
            'luas_m2' => 16,
            'kapasitas' => 1,
            'fasilitas' => 'AC, Wi-Fi, Kamar Mandi Dalam, Meja Belajar',
        ]);

        Unit::create([
            'nama_unit' => 'Blok B-01',
            'tipe' => 'rumah',
            'nominal_iuran' => 150000,
            'status' => 'kosong',
            'luas_m2' => 54,
            'kapasitas' => 4,
            'fasilitas' => 'Carport, 2 Kamar Tidur, Dapur, Air PDAM',
        ]);

        User::create([
            'name' => 'Admin Pengelola',
            'email' => 'admin@hunianhub.test',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'remember_token' => Str::random(10),
            'no_hp' => '081234567890',
            'role' => 'admin',
        ]);

        $penghuni1 = User::create([
            'unit_id' => $unit1->id,
            'name' => 'Budi Santoso',
            'email' => 'budi@hunianhub.test',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'remember_token' => Str::random(10),
            'no_hp' => '081298765432',
            'nik' => '3573011205030001',
            'asal_daerah' => 'Malang, Jawa Timur',
            'status_penghuni' => 'mahasiswa',
            'kontak_darurat' => '081233445566 (Orang Tua)',
            'tanggal_masuk' => now()->subMonths(2)->toDateString(),
            'estimasi_selesai' => now()->addMonths(10)->toDateString(),
            'status_lapor_rt' => 'menunggu_verifikasi',
            'role' => 'penghuni',
        ]);

        $penghuni2 = User::create([
            'unit_id' => $unit2->id,
            'name' => 'Siti Rahma',
            'email' => 'siti@hunianhub.test',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'remember_token' => Str::random(10),
            'no_hp' => '081355556666',
            'nik' => '3404075508040002',
            'asal_daerah' => 'Sleman, DI Yogyakarta',
            'status_penghuni' => 'mahasiswa',
            'kontak_darurat' => '081377889900 (Wali)',
            'tanggal_masuk' => now()->subMonths(4)->toDateString(),
            'estimasi_selesai' => now()->addMonths(8)->toDateString(),
            'status_lapor_rt' => 'tercatat_rt',
            'role' => 'penghuni',
        ]);

        RiwayatHunian::create([
            'unit_id' => $unit1->id,
            'user_id' => $penghuni1->id,
            'tanggal_masuk' => now()->subMonths(2)->toDateString(),
            'status' => 'aktif',
            'catatan' => 'Registrasi awal penghuni',
        ]);

        RiwayatHunian::create([
            'unit_id' => $unit2->id,
            'user_id' => $penghuni2->id,
            'tanggal_masuk' => now()->subMonths(4)->toDateString(),
            'status' => 'aktif',
            'catatan' => 'Registrasi awal penghuni',
        ]);

        TiketLaporan::create([
            'user_id' => $penghuni1->id,
            'unit_id' => $unit1->id,
            'judul' => 'Keran kamar mandi bocor',
            'kategori' => 'air',
            'deskripsi' => 'Keran air di kamar mandi menetes terus sejak kemarin malam.',
            'status' => 'pending',
        ]);

        TiketLaporan::create([
            'user_id' => $penghuni2->id,
            'unit_id' => $unit2->id,
            'judul' => 'Wi-Fi lantai 2 putus-putus',
            'kategori' => 'wifi',
            'deskripsi' => 'Koneksi Wi-Fi sering disconnect saat malam hari.',
            'status' => 'proses',
        ]);

        TagihanIuran::create([
            'unit_id' => $unit1->id,
            'user_id' => $penghuni1->id,
            'periode' => 'Desember 2026',
            'nominal' => $unit1->nominal_iuran,
            'status' => 'belum_bayar',
        ]);

        TagihanIuran::create([
            'unit_id' => $unit2->id,
            'user_id' => $penghuni2->id,
            'periode' => 'Desember 2026',
            'nominal' => $unit2->nominal_iuran,
            'status' => 'lunas',
            'tanggal_bayar' => now(),
        ]);

        $this->call(RiwayatPenangananSeeder::class);
    }
}
