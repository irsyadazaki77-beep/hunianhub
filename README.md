# HunianHub

**Rancang Bangun Sistem Manajemen Layanan Penghuni dan Pelaporan Fasilitas Permukiman Berbasis Laravel 13 – HunianHub**

Tugas Besar / Ujian Akhir Semester (UAS) — Mata Kuliah Pengembangan Aplikasi Web (PAW)  
Program Studi S1 Sistem Informasi, Telkom University Surabaya

## Topik SDGs
- **SDG 11:** Sustainable Cities and Communities (Kota dan Permukiman yang Berkelanjutan)

## Struktur Branch & Pembagian Tim (Kelompok 6)
- `main` — Branch utama/produksi (terproteksi, wajib lewat Pull Request)
- `develop` — Branch integrasi/cadangan sebelum masuk ke `main`

| Anggota | Branch | Fokus Fitur |
| :--- | :--- | :--- |
| **Zaki** | `zaki-auth-unit` | Setup, Auth & Role, Manajemen Unit/Kamar |
| **Daniel** | `daniel-tiket-laporan` | Tiket Laporan Kerusakan & Upload Foto Bukti |
| **Nabil** | `nabil-penanganan-tracking` | Penanganan, Tracking Status (DataTables) & Dashboard |
| **Deva** | `deva-tagihan-pdf` | Tagihan Iuran, Upload Bukti Bayar & Cetak PDF DomPDF |

## Alur Kerja Git (Workflow)
1. Jangan commit langsung ke `main` atau `develop`.
2. Kerjakan fitur di branch masing-masing:
   ```bash
   git checkout <nama-branch-kamu>
   ```
3. Push ke GitHub lalu buat **Pull Request** ke `develop` (untuk uji coba/gabung bareng) atau ke `main` setelah siap.
