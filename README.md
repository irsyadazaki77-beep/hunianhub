# HunianHub

**Rancang Bangun Sistem Manajemen Layanan Penghuni, Pendataan Penduduk Nonpermanen, dan Pelaporan Fasilitas Permukiman Berbasis Laravel 13 – HunianHub**

Tugas Besar / Ujian Akhir Semester (UAS) — Mata Kuliah Pengembangan Aplikasi Web (PAW)  
Program Studi S1 Sistem Informasi, Telkom University Surabaya

- **Live Demo (Railway):** https://hunianhub-production.up.railway.app
- **Topik SDGs:** **SDG 11** — *Sustainable Cities and Communities*
- **Kepatuhan Regulasi:** **Permendagri No. 74 Tahun 2022** (Pendataan Penduduk Nonpermanen / Wajib Lapor RT/RW 1×24 Jam)

---

## Fitur Utama

- **Auth, Role & Profil:** Login/Register, Lupa & Reset Password, Role Middleware (`admin`/`penghuni`), Rate Limit, Upload Foto KTP Privat (`/ktp/{user}`), dan validasi Bahasa Indonesia.
- **Manajemen Unit & Kamar:** CRUD unit dengan fasilitas, luas (m²), kapasitas, foto kamar, filter Tipe/Status, detail tiket & tagihan per unit, serta riwayat keluar/masuk (`riwayat_hunians`).
- **Pendataan Penduduk Nonpermanen (RT/RW):** Verifikasi & batal verifikasi status lapor diri, deteksi *overdue* `> 24 jam`, penempatan/pindah unit & check-out, serta ekspor **PDF DomPDF & CSV**.
- **Tiket Laporan Kerusakan (Daniel):** Form drag & drop, preview & lightbox foto, penghitung karakter, download foto terproteksi, dan filter pencarian.
- **Tracking & Penanganan (Nabil):** Dashboard analitik Chart.js, DataTables serverside (Vite), stepper timeline status, dan CRUD riwayat penanganan sinkron.
- **Tagihan Iuran & Kuitansi (Deva):** Generate tagihan bulanan, upload bukti bayar, verifikasi/tolak Admin, cetak **Kuitansi PDF** & **Laporan Bulanan PDF**.
- **Asisten Virtual AI — *Teras* (Class AI):**
  - Mode **hemat token** (*0-token hybrid fast path* untuk sapaan, FAQ, cek status DB, ringkasan keuangan, & daftar unit kosong).
  - Kuota harian per user & admin (`CLASS_AI_DAILY_QUOTA`, `CLASS_AI_ADMIN_DAILY_QUOTA`) + fallback otomatis **Mode Offline**.
  - **Alur interaktif ala *Veronika*:** penghuni cukup mengeluh di chat → muncul **Kartu Konfirmasi** → klik **`Kirim Laporan Sekarang`** langsung membuat tiket ke database (anti-duplikat 10 menit, 0 token AI).

---

## Akun Demo

Password default untuk seluruh akun demo: **`password`**

| Peran | Email | Keterangan |
| :--- | :--- | :--- |
| **Admin / Pengelola** | `admin@hunianhub.test` | Akses seluruh panel operasional, RT/RW, tracking, & tagihan |
| **Penghuni 1** | `budi@hunianhub.test` | Kamar A-01 (`menunggu_verifikasi`, ada tiket & tagihan belum bayar) |
| **Penghuni 2** | `siti@hunianhub.test` | Kamar A-02 (`tercatat_rt`, tagihan lunas) |

---

## Struktur Branch & Pembagian Tim (Kelompok 6)

- `main` — Branch rilis stabil (wajib via Pull Request)
- `develop` — Branch integrasi aktif (terhubung auto-deploy ke Railway)

| Anggota | Branch | Fokus Fitur |
| :--- | :--- | :--- |
| **Zaki** | `zaki-auth-unit`, `zaki-teras-ai` | Setup, Auth & Role, Manajemen Unit, Pendataan Nonpermanen RT/RW, Asisten AI **Teras**, & Deploy Railway |
| **Daniel** | `daniel-tiket-laporan` | Tiket Laporan Kerusakan, Drag & Drop Upload Foto, Lightbox, & Feature Test |
| **Nabil** | `nabil-penanganan-tracking` | Penanganan, Tracking Status (DataTables Vite), Grafik Chart.js, & Feature Test |
| **Deva** | `deva-tagihan-pdf` | Tagihan Iuran, Upload Bukti Bayar, Cetak Kuitansi & Laporan Bulanan DomPDF, & Feature Test |

---

## Cara Menjalankan di Lokal

**Prasyarat:** PHP `>= 8.4`, Composer 2, Node.js `>= 20`, SQLite/MySQL.

```bash
git clone https://github.com/irsyadazaki77-beep/hunianhub.git
cd hunianhub
git checkout develop

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed

php artisan serve
```

### Konfigurasi Opsional Asisten AI **Teras** (`.env`)
Tanpa API key, **Teras** tetap berjalan normal menggunakan **0-Token Fast Path / Mode Offline**. Untuk mengaktifkan mode AI penuh:

```env
CLASS_AI_BASE_URL=https://router.classai.id/v1
CLASS_AI_API_KEY=<isi-api-key-anda>
CLASS_AI_MODEL=deepseek-v4.1-flash
CLASS_AI_DAILY_QUOTA=20
CLASS_AI_ADMIN_DAILY_QUOTA=50
```

> **Keamanan:** Jangan pernah meng-commit file `.env` atau API key ke GitHub.

---

## Pengujian Otomatis

```bash
php artisan test
```

Mencakup `AuthAndUnitTest`, `TerasAssistantTest`, `TicketTest`, `PenangananTrackingTest`, dan `TagihanIuranTest`.
