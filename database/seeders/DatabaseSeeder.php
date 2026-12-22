<?php

namespace Database\Seeders;

use App\Models\RiwayatHunian;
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
        // Admin pengelola lingkungan / RT
        User::factory()->create([
            'name' => 'Admin Pengelola',
            'email' => 'admin@hunianhub.test',
            'no_hp' => '081234567890',
            'role' => 'admin',
        ]);

        // Data unit kos-kosan & rumah warga yang realistis
        $unitsData = [
            // Kos Bu Dura
            [
                'nama_unit' => 'Kos Bu Dura - Kamar 01',
                'tipe' => 'kamar',
                'nominal_iuran' => 850000,
                'status' => 'terisi',
                'luas_m2' => 12,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Kasur, Lemari',
            ],
            [
                'nama_unit' => 'Kos Bu Dura - Kamar 02',
                'tipe' => 'kamar',
                'nominal_iuran' => 850000,
                'status' => 'terisi',
                'luas_m2' => 12,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Meja Belajar, Lemari',
            ],
            [
                'nama_unit' => 'Kos Bu Dura - Kamar 03',
                'tipe' => 'kamar',
                'nominal_iuran' => 750000,
                'status' => 'terisi',
                'luas_m2' => 10,
                'kapasitas' => 1,
                'fasilitas' => 'Kipas Angin, Kamar Mandi Luar, Wi-Fi, Kasur, Lemari',
            ],
            [
                'nama_unit' => 'Kos Bu Dura - Kamar 04',
                'tipe' => 'kamar',
                'nominal_iuran' => 950000,
                'status' => 'terisi',
                'luas_m2' => 15,
                'kapasitas' => 2,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Water Heater, Balkon',
            ],
            [
                'nama_unit' => 'Kos Bu Dura - Kamar 05',
                'tipe' => 'kamar',
                'nominal_iuran' => 800000,
                'status' => 'kosong',
                'luas_m2' => 12,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Kasur',
            ],

            // Kos Bu Nanik
            [
                'nama_unit' => 'Kos Bu Nanik - Kamar A1',
                'tipe' => 'kamar',
                'nominal_iuran' => 900000,
                'status' => 'terisi',
                'luas_m2' => 14,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Dapur Bersama, Kulkas',
            ],
            [
                'nama_unit' => 'Kos Bu Nanik - Kamar A2',
                'tipe' => 'kamar',
                'nominal_iuran' => 900000,
                'status' => 'terisi',
                'luas_m2' => 14,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Meja Belajar, Lemari',
            ],
            [
                'nama_unit' => 'Kos Bu Nanik - Kamar A3',
                'tipe' => 'kamar',
                'nominal_iuran' => 750000,
                'status' => 'terisi',
                'luas_m2' => 11,
                'kapasitas' => 1,
                'fasilitas' => 'Kipas Angin, Kamar Mandi Dalam, Wi-Fi, Kasur',
            ],
            [
                'nama_unit' => 'Kos Bu Nanik - Kamar B1',
                'tipe' => 'kamar',
                'nominal_iuran' => 1000000,
                'status' => 'terisi',
                'luas_m2' => 16,
                'kapasitas' => 2,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Water Heater, Lemari Besar',
            ],
            [
                'nama_unit' => 'Kos Bu Nanik - Kamar B2',
                'tipe' => 'kamar',
                'nominal_iuran' => 850000,
                'status' => 'kosong',
                'luas_m2' => 13,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Dapur Bersama',
            ],

            // Kos Pak Hendra
            [
                'nama_unit' => 'Kos Pak Hendra - Kamar 101',
                'tipe' => 'kamar',
                'nominal_iuran' => 700000,
                'status' => 'terisi',
                'luas_m2' => 10,
                'kapasitas' => 1,
                'fasilitas' => 'Kipas Angin, Wi-Fi, Parkir Motor, Kasur, Lemari',
            ],
            [
                'nama_unit' => 'Kos Pak Hendra - Kamar 102',
                'tipe' => 'kamar',
                'nominal_iuran' => 800000,
                'status' => 'terisi',
                'luas_m2' => 12,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Wi-Fi, Kamar Mandi Luar, Meja Belajar',
            ],
            [
                'nama_unit' => 'Kos Pak Hendra - Kamar 103',
                'tipe' => 'kamar',
                'nominal_iuran' => 850000,
                'status' => 'terisi',
                'luas_m2' => 12,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Parkir Motor',
            ],
            [
                'nama_unit' => 'Kos Pak Hendra - Kamar 104',
                'tipe' => 'kamar',
                'nominal_iuran' => 700000,
                'status' => 'terisi',
                'luas_m2' => 10,
                'kapasitas' => 1,
                'fasilitas' => 'Kipas Angin, Wi-Fi, Dapur Umum, Lemari',
            ],
            [
                'nama_unit' => 'Kos Pak Hendra - Kamar 105',
                'tipe' => 'kamar',
                'nominal_iuran' => 750000,
                'status' => 'kosong',
                'luas_m2' => 11,
                'kapasitas' => 1,
                'fasilitas' => 'Kipas Angin, Kamar Mandi Dalam, Wi-Fi',
            ],

            // Kos Melati Asri
            [
                'nama_unit' => 'Kos Melati Asri - Kamar 01',
                'tipe' => 'kamar',
                'nominal_iuran' => 1250000,
                'status' => 'terisi',
                'luas_m2' => 18,
                'kapasitas' => 1,
                'fasilitas' => 'AC, TV, Kamar Mandi Dalam, Water Heater, Wi-Fi, Parkir Mobil',
            ],
            [
                'nama_unit' => 'Kos Melati Asri - Kamar 02',
                'tipe' => 'kamar',
                'nominal_iuran' => 1200000,
                'status' => 'terisi',
                'luas_m2' => 16,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Water Heater, Wi-Fi, Balkon',
            ],
            [
                'nama_unit' => 'Kos Melati Asri - Kamar 03',
                'tipe' => 'kamar',
                'nominal_iuran' => 1100000,
                'status' => 'terisi',
                'luas_m2' => 15,
                'kapasitas' => 1,
                'fasilitas' => 'AC, Kamar Mandi Dalam, Wi-Fi, Meja Kerja, Kulkas Mini',
            ],

            // Kontrakan & Rumah Warga
            [
                'nama_unit' => 'Kontrakan Pak Darman - Blok B-01',
                'tipe' => 'rumah',
                'nominal_iuran' => 200000,
                'status' => 'terisi',
                'luas_m2' => 54,
                'kapasitas' => 4,
                'fasilitas' => '2 Kamar Tidur, Dapur, Carport, Air PDAM',
            ],
            [
                'nama_unit' => 'Kontrakan Pak Darman - Blok B-02',
                'tipe' => 'rumah',
                'nominal_iuran' => 200000,
                'status' => 'terisi',
                'luas_m2' => 54,
                'kapasitas' => 4,
                'fasilitas' => '2 Kamar Tidur, Teras, Parkir Motor, Air Sumur Bor',
            ],
            [
                'nama_unit' => 'Rumah Warga - Blok C-01',
                'tipe' => 'rumah',
                'nominal_iuran' => 150000,
                'status' => 'terisi',
                'luas_m2' => 72,
                'kapasitas' => 5,
                'fasilitas' => '3 Kamar Tidur, Garasi, Taman Depan',
            ],
            [
                'nama_unit' => 'Kontrakan Bu Yanti - Blok D-01',
                'tipe' => 'rumah',
                'nominal_iuran' => 175000,
                'status' => 'kosong',
                'luas_m2' => 48,
                'kapasitas' => 3,
                'fasilitas' => '2 Kamar Tidur, Dapur, Parkir Motor',
            ],
        ];

        $units = [];
        foreach ($unitsData as $data) {
            $units[$data['nama_unit']] = Unit::create($data);
        }

        // 20 penghuni aktif di berbagai kos-kosan dan kontrakan
        $penghuniData = [
            // Kos Bu Dura
            [
                'unit' => 'Kos Bu Dura - Kamar 01',
                'name' => 'Budi Santoso',
                'email' => 'budi@hunianhub.test',
                'no_hp' => '081298765432',
                'nik' => '3573011205030001',
                'asal_daerah' => 'Malang, Jawa Timur',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081233445566 (Orang Tua)',
                'status_lapor_rt' => 'menunggu_verifikasi',
                'tanggal_masuk' => '2026-08-10',
                'estimasi_selesai' => '2027-08-10',
            ],
            [
                'unit' => 'Kos Bu Dura - Kamar 02',
                'name' => 'Siti Rahma',
                'email' => 'siti@hunianhub.test',
                'no_hp' => '081355556666',
                'nik' => '3404075508040002',
                'asal_daerah' => 'Sleman, DI Yogyakarta',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081377889900 (Wali)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-07-01',
                'estimasi_selesai' => '2027-07-01',
            ],
            [
                'unit' => 'Kos Bu Dura - Kamar 03',
                'name' => 'Dimas Prakoso',
                'email' => 'dimas.prakoso@hunianhub.test',
                'no_hp' => '085641223344',
                'nik' => '3374061804020003',
                'asal_daerah' => 'Semarang, Jawa Tengah',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081229001122 (Ayah)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-08-20',
                'estimasi_selesai' => '2027-08-20',
            ],
            [
                'unit' => 'Kos Bu Dura - Kamar 04',
                'name' => 'Rizky Ramadhan',
                'email' => 'rizky.ramadhan@hunianhub.test',
                'no_hp' => '082112345678',
                'nik' => '3273020909990004',
                'asal_daerah' => 'Bandung, Jawa Barat',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081394002211 (Ibu)',
                'status_lapor_rt' => 'belum_lapor',
                'tanggal_masuk' => '2026-12-18',
                'estimasi_selesai' => '2027-12-18',
            ],

            // Kos Bu Nanik
            [
                'unit' => 'Kos Bu Nanik - Kamar A1',
                'name' => 'Putri Maharani',
                'email' => 'putri.maharani@hunianhub.test',
                'no_hp' => '081398001122',
                'nik' => '3578044703030005',
                'asal_daerah' => 'Surabaya, Jawa Timur',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081231004455 (Ibu)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-07-15',
                'estimasi_selesai' => '2027-07-15',
            ],
            [
                'unit' => 'Kos Bu Nanik - Kamar A2',
                'name' => 'Nadia Kusuma',
                'email' => 'nadia.kusuma@hunianhub.test',
                'no_hp' => '085788990011',
                'nik' => '3372056211040006',
                'asal_daerah' => 'Solo, Jawa Tengah',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081326778899 (Orang Tua)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-08-05',
                'estimasi_selesai' => '2027-08-05',
            ],
            [
                'unit' => 'Kos Bu Nanik - Kamar A3',
                'name' => 'Ayu Lestari',
                'email' => 'ayu.lestari@hunianhub.test',
                'no_hp' => '087812340987',
                'nik' => '1371015006020007',
                'asal_daerah' => 'Padang, Sumatera Barat',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081266778800 (Kakak)',
                'status_lapor_rt' => 'menunggu_verifikasi',
                'tanggal_masuk' => '2026-12-01',
                'estimasi_selesai' => '2027-06-01',
            ],
            [
                'unit' => 'Kos Bu Nanik - Kamar B1',
                'name' => 'Dewi Kartika',
                'email' => 'dewi.kartika@hunianhub.test',
                'no_hp' => '081244556677',
                'nik' => '5171024802000008',
                'asal_daerah' => 'Denpasar, Bali',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081238001234 (Ibu)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-06-12',
                'estimasi_selesai' => '2027-06-12',
            ],
            [
                'unit' => 'Kos Bu Nanik - Kamar B1',
                'name' => 'Intan Permata',
                'email' => 'intan.permata@hunianhub.test',
                'no_hp' => '082233445599',
                'nik' => '3271046107030009',
                'asal_daerah' => 'Bogor, Jawa Barat',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081311223344 (Orang Tua)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-06-12',
                'estimasi_selesai' => '2027-06-12',
            ],

            // Kos Pak Hendra
            [
                'unit' => 'Kos Pak Hendra - Kamar 101',
                'name' => 'Fajar Nugroho',
                'email' => 'fajar.nugroho@hunianhub.test',
                'no_hp' => '085266778899',
                'nik' => '3302181503030010',
                'asal_daerah' => 'Purwokerto, Jawa Tengah',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081227112233 (Ayah)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-08-01',
                'estimasi_selesai' => '2027-08-01',
            ],
            [
                'unit' => 'Kos Pak Hendra - Kamar 102',
                'name' => 'Arif Hidayat',
                'email' => 'arif.hidayat@hunianhub.test',
                'no_hp' => '081367891234',
                'nik' => '1271032201980011',
                'asal_daerah' => 'Medan, Sumatera Utara',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081265009988 (Saudara)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-05-10',
                'estimasi_selesai' => '2027-05-10',
            ],
            [
                'unit' => 'Kos Pak Hendra - Kamar 103',
                'name' => 'Bagas Saputra',
                'email' => 'bagas.saputra@hunianhub.test',
                'no_hp' => '085399887766',
                'nik' => '1671020412010012',
                'asal_daerah' => 'Palembang, Sumatera Selatan',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081271223344 (Orang Tua)',
                'status_lapor_rt' => 'belum_lapor',
                'tanggal_masuk' => '2026-12-19',
                'estimasi_selesai' => '2027-06-19',
            ],
            [
                'unit' => 'Kos Pak Hendra - Kamar 104',
                'name' => 'Galih Pratama',
                'email' => 'galih.pratama@hunianhub.test',
                'no_hp' => '087755443322',
                'nik' => '3274011905040013',
                'asal_daerah' => 'Cirebon, Jawa Barat',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081224556677 (Ibu)',
                'status_lapor_rt' => 'menunggu_verifikasi',
                'tanggal_masuk' => '2026-11-28',
                'estimasi_selesai' => '2027-11-28',
            ],

            // Kos Melati Asri
            [
                'unit' => 'Kos Melati Asri - Kamar 01',
                'name' => 'Hendra Wijaya',
                'email' => 'hendra.wijaya@hunianhub.test',
                'no_hp' => '081188990022',
                'nik' => '6471010808950014',
                'asal_daerah' => 'Balikpapan, Kalimantan Timur',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081254007788 (Istri)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-03-01',
                'estimasi_selesai' => '2027-03-01',
            ],
            [
                'unit' => 'Kos Melati Asri - Kamar 02',
                'name' => 'Rina Oktaviani',
                'email' => 'rina.oktaviani@hunianhub.test',
                'no_hp' => '081299001133',
                'nik' => '6171045210970015',
                'asal_daerah' => 'Pontianak, Kalimantan Barat',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081345667788 (Orang Tua)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-04-15',
                'estimasi_selesai' => '2027-04-15',
            ],
            [
                'unit' => 'Kos Melati Asri - Kamar 03',
                'name' => 'Taufik Maulana',
                'email' => 'taufik.maulana@hunianhub.test',
                'no_hp' => '081344556688',
                'nik' => '7371051103960016',
                'asal_daerah' => 'Makassar, Sulawesi Selatan',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081342009911 (Ayah)',
                'status_lapor_rt' => 'menunggu_verifikasi',
                'tanggal_masuk' => '2026-12-05',
                'estimasi_selesai' => '2027-12-05',
            ],

            // Kontrakan & Rumah Warga
            [
                'unit' => 'Kontrakan Pak Darman - Blok B-01',
                'name' => 'Agus Setiawan',
                'email' => 'agus.setiawan@hunianhub.test',
                'no_hp' => '081277665544',
                'nik' => '3275021406880017',
                'asal_daerah' => 'Bekasi, Jawa Barat',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081288997766 (Istri)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-01-10',
                'estimasi_selesai' => '2027-01-10',
            ],
            [
                'unit' => 'Kontrakan Pak Darman - Blok B-02',
                'name' => 'Sri Wahyuni',
                'email' => 'sri.wahyuni@hunianhub.test',
                'no_hp' => '085678901234',
                'nik' => '6371024909920018',
                'asal_daerah' => 'Banjarmasin, Kalimantan Selatan',
                'status_penghuni' => 'lainnya',
                'kontak_darurat' => '081251003344 (Suami)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2026-02-20',
                'estimasi_selesai' => '2027-02-20',
            ],
            [
                'unit' => 'Rumah Warga - Blok C-01',
                'name' => 'Eko Prasetyo',
                'email' => 'eko.prasetyo@hunianhub.test',
                'no_hp' => '081233998877',
                'nik' => '3509190207850019',
                'asal_daerah' => 'Jember, Jawa Timur',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081234990011 (Istri)',
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => '2025-11-01',
                'estimasi_selesai' => '2027-11-01',
            ],
            [
                'unit' => 'Kos Bu Dura - Kamar 04',
                'name' => 'Farhan Alfarizi',
                'email' => 'farhan.alfarizi@hunianhub.test',
                'no_hp' => '082199887711',
                'nik' => '3471031608040020',
                'asal_daerah' => 'Yogyakarta, DI Yogyakarta',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081328004455 (Ibu)',
                'status_lapor_rt' => 'belum_lapor',
                'tanggal_masuk' => '2026-12-22',
                'estimasi_selesai' => '2027-06-22',
            ],
        ];

        $penghunis = [];
        foreach ($penghuniData as $data) {
            $unit = $units[$data['unit']];
            $penghuni = User::factory()->create([
                'unit_id' => $unit->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'no_hp' => $data['no_hp'],
                'nik' => $data['nik'],
                'asal_daerah' => $data['asal_daerah'],
                'status_penghuni' => $data['status_penghuni'],
                'kontak_darurat' => $data['kontak_darurat'],
                'status_lapor_rt' => $data['status_lapor_rt'],
                'tanggal_masuk' => $data['tanggal_masuk'],
                'estimasi_selesai' => $data['estimasi_selesai'],
                'role' => 'penghuni',
            ]);

            $penghunis[$data['email']] = $penghuni;

            RiwayatHunian::create([
                'unit_id' => $unit->id,
                'user_id' => $penghuni->id,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'status' => 'aktif',
                'catatan' => 'Penghuni aktif saat ini',
            ]);
        }

        // Contoh mantan penghuni di riwayat hunian
        $alumni = [
            [
                'unit' => 'Kos Bu Dura - Kamar 05',
                'name' => 'Rendi Kurniawan',
                'email' => 'rendi.alumni@hunianhub.test',
                'no_hp' => '081234009911',
                'nik' => '3573021001010091',
                'asal_daerah' => 'Kediri, Jawa Timur',
                'status_penghuni' => 'mahasiswa',
                'kontak_darurat' => '081234009900 (Orang Tua)',
                'tanggal_masuk' => '2025-08-01',
                'tanggal_keluar' => '2026-08-01',
                'catatan' => 'Lulus kuliah dan kembali ke kota asal',
            ],
            [
                'unit' => 'Kos Bu Nanik - Kamar B2',
                'name' => 'Larasati Puspita',
                'email' => 'larasati.alumni@hunianhub.test',
                'no_hp' => '081355008822',
                'nik' => '3374015503000092',
                'asal_daerah' => 'Magelang, Jawa Tengah',
                'status_penghuni' => 'pekerja',
                'kontak_darurat' => '081355008811 (Ibu)',
                'tanggal_masuk' => '2025-06-15',
                'tanggal_keluar' => '2026-10-15',
                'catatan' => 'Pindah tugas ke kantor cabang Jakarta',
            ],
        ];

        foreach ($alumni as $item) {
            $user = User::factory()->create([
                'unit_id' => null,
                'name' => $item['name'],
                'email' => $item['email'],
                'no_hp' => $item['no_hp'],
                'nik' => $item['nik'],
                'asal_daerah' => $item['asal_daerah'],
                'status_penghuni' => $item['status_penghuni'],
                'kontak_darurat' => $item['kontak_darurat'],
                'status_lapor_rt' => 'tercatat_rt',
                'tanggal_masuk' => $item['tanggal_masuk'],
                'estimasi_selesai' => $item['tanggal_keluar'],
                'role' => 'penghuni',
            ]);

            RiwayatHunian::create([
                'unit_id' => $units[$item['unit']]->id,
                'user_id' => $user->id,
                'tanggal_masuk' => $item['tanggal_masuk'],
                'tanggal_keluar' => $item['tanggal_keluar'],
                'status' => 'selesai',
                'catatan' => $item['catatan'],
            ]);
        }

        // Tiket laporan awal (yang lain akan ditambahkan oleh RiwayatPenangananSeeder)
        $budi = $penghunis['budi@hunianhub.test'];
        $siti = $penghunis['siti@hunianhub.test'];

        TiketLaporan::create([
            'user_id' => $budi->id,
            'unit_id' => $budi->unit_id,
            'judul' => 'Keran kamar mandi bocor',
            'kategori' => 'air',
            'deskripsi' => 'Keran air di kamar mandi Kos Bu Dura - Kamar 01 menetes terus sejak kemarin malam.',
            'status' => 'pending',
        ]);

        TiketLaporan::create([
            'user_id' => $siti->id,
            'unit_id' => $siti->unit_id,
            'judul' => 'Wi-Fi lantai 2 putus-putus',
            'kategori' => 'wifi',
            'deskripsi' => 'Koneksi Wi-Fi di Kos Bu Dura sering disconnect saat malam hari.',
            'status' => 'proses',
        ]);

        // Tagihan awal Desember 2026 untuk akun demo
        TagihanIuran::create([
            'unit_id' => $budi->unit_id,
            'user_id' => $budi->id,
            'periode' => 'Desember 2026',
            'nominal' => $units['Kos Bu Dura - Kamar 01']->nominal_iuran,
            'status' => 'belum_bayar',
        ]);

        TagihanIuran::create([
            'unit_id' => $siti->unit_id,
            'user_id' => $siti->id,
            'periode' => 'Desember 2026',
            'nominal' => $units['Kos Bu Dura - Kamar 02']->nominal_iuran,
            'status' => 'lunas',
            'tanggal_bayar' => now(),
        ]);

        $this->call([
            RiwayatPenangananSeeder::class,
            TagihanIuranSeeder::class,
        ]);
    }
}
