<?php

namespace Database\Seeders;

use App\Models\TagihanIuran;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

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
        ]);

        $unit2 = Unit::create([
            'nama_unit' => 'Kamar A-02',
            'tipe' => 'kamar',
            'nominal_iuran' => 850000,
            'status' => 'terisi',
        ]);

        Unit::create([
            'nama_unit' => 'Blok B-01',
            'tipe' => 'rumah',
            'nominal_iuran' => 150000,
            'status' => 'kosong',
        ]);

        User::factory()->create([
            'name' => 'Admin Pengelola',
            'email' => 'admin@hunianhub.test',
            'no_hp' => '081234567890',
            'role' => 'admin',
        ]);

        $penghuni1 = User::factory()->create([
            'unit_id' => $unit1->id,
            'name' => 'Budi Santoso',
            'email' => 'budi@hunianhub.test',
            'no_hp' => '081298765432',
            'nik' => '3573011205030001',
            'asal_daerah' => 'Malang, Jawa Timur',
            'status_penghuni' => 'mahasiswa',
            'kontak_darurat' => '081233445566 (Orang Tua)',
            'status_lapor_rt' => 'menunggu_verifikasi',
            'role' => 'penghuni',
        ]);

        $penghuni2 = User::factory()->create([
            'unit_id' => $unit2->id,
            'name' => 'Siti Rahma',
            'email' => 'siti@hunianhub.test',
            'no_hp' => '081355556666',
            'nik' => '3404075508040002',
            'asal_daerah' => 'Sleman, DI Yogyakarta',
            'status_penghuni' => 'mahasiswa',
            'kontak_darurat' => '081377889900 (Wali)',
            'status_lapor_rt' => 'tercatat_rt',
            'role' => 'penghuni',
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
