<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Lapor Diri Penduduk Nonpermanen - {{ $user->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10.5px;
            color: #1f2937;
            line-height: 1.42;
            margin: 14px 28px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #111111;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h2 {
            margin: 0;
            font-size: 16px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .header p {
            margin: 3px 0 0;
            font-size: 10px;
            color: #4b5563;
        }
        .doc-title {
            text-align: center;
            margin: 10px 0 12px;
        }
        .doc-title h3 {
            margin: 0;
            font-size: 13px;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .doc-title .nomor {
            font-size: 10px;
            color: #4b5563;
            margin-top: 3px;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px;
        }
        table.meta td {
            padding: 3.5px 6px;
            vertical-align: top;
        }
        table.meta td.label {
            width: 32%;
            color: #374151;
            font-weight: bold;
        }
        table.meta td.sep {
            width: 3%;
        }
        .status-box {
            border: 1px solid #16a34a;
            background-color: #f0fdf4;
            color: #166534;
            padding: 7px 11px;
            border-radius: 4px;
            font-size: 10px;
            margin: 10px 0 14px;
        }
        .sign-wrap {
            width: 100%;
            margin-top: 20px;
        }
        .sign-wrap td {
            width: 50%;
            vertical-align: top;
            text-align: center;
        }
        .sign-space {
            height: 44px;
        }
        .footer-note {
            margin-top: 14px;
            font-size: 8.5px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>HunianHub — Pengelola &amp; Pendataan RT/RW</h2>
        <p>Sistem Informasi Layanan Penghuni &amp; Pendataan Penduduk Nonpermanen (Permendagri No. 74 Tahun 2022)</p>
    </div>

    <div class="doc-title">
        <h3>Surat Bukti Lapor Diri Penduduk Nonpermanen</h3>
        <div class="nomor">Nomor: RT/HH/{{ now()->format('Y/m') }}/{{ str_pad((string) $user->id, 4, '0', STR_PAD_LEFT) }}</div>
    </div>

    <p>
        Yang bertanda tangan di bawah ini, Pengelola / Pengurus RT/RW HunianHub menerangkan bahwa penduduk nonpermanen
        berikut telah melaporkan diri dan tercatat pada sistem pendataan sesuai ketentuan Permendagri No. 74 Tahun 2022:
    </p>

    <table class="meta">
        <tr>
            <td class="label">Nama Lengkap</td>
            <td class="sep">:</td>
            <td><strong>{{ $user->name }}</strong></td>
        </tr>
        <tr>
            <td class="label">Nomor Induk Kependudukan (NIK)</td>
            <td class="sep">:</td>
            <td>{{ $user->nik ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Asal Daerah / Domisili KTP</td>
            <td class="sep">:</td>
            <td>{{ $user->asal_daerah ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Status Penghuni</td>
            <td class="sep">:</td>
            <td>{{ $user->status_penghuni ? ucfirst($user->status_penghuni) : '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nomor Telepon / WhatsApp</td>
            <td class="sep">:</td>
            <td>{{ $user->no_hp ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kontak Darurat</td>
            <td class="sep">:</td>
            <td>{{ $user->kontak_darurat ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Unit / Tempat Tinggal</td>
            <td class="sep">:</td>
            <td>{{ $user->unit->nama_unit ?? 'Belum ditempatkan' }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Masuk</td>
            <td class="sep">:</td>
            <td>{{ $user->tanggal_masuk?->format('d/m/Y') ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Estimasi Selesai Tinggal</td>
            <td class="sep">:</td>
            <td>{{ $user->estimasi_selesai?->format('d/m/Y') ?? '-' }}</td>
        </tr>
    </table>

    <div class="status-box">
        <strong>Status Lapor Diri RT/RW:</strong>
        {{ strtoupper(str_replace('_', ' ', $user->status_lapor_rt)) }}
        — Diverifikasi dalam sistem HunianHub pada {{ now()->format('d/m/Y H:i') }} WIB.
        @if ($user->penyerahanRt)
            <br><strong>Batch Penyerahan ke {{ $user->penyerahanRt->tujuan_rt }}:</strong>
            No. {{ $user->penyerahanRt->nomor_surat }}
            (Tanggal setor: {{ $user->penyerahanRt->tanggal_setor?->format('d/m/Y') }})
        @endif
    </div>

    <p>
        Surat bukti ini diterbitkan untuk keperluan administrasi tempat tinggal sementara (kampus, tempat kerja,
        maupun pelaporan lingkungan RT/RW). Data identitas disimpan secara aman dan hanya digunakan untuk keperluan
        pendataan kependudukan nonpermanen.
    </p>

    <table class="sign-wrap">
        <tr>
            <td>
                Mengetahui,<br>
                Penghuni / Pelapor
                <div class="sign-space"></div>
                <strong>({{ $user->name }})</strong>
            </td>
            <td>
                Surabaya, {{ now()->format('d/m/Y') }}<br>
                Pengelola / Pengurus RT/RW
                <div class="sign-space"></div>
                <strong>(___________________________)</strong>
            </td>
        </tr>
    </table>

    @if (! empty($qrUrl))
        <table style="width: 100%; border: 1px solid #e6e6e2; border-radius: 6px; padding: 6px; margin: 12px 0 0; background-color: #f6f6f3;">
            <tr>
                @if (! empty($qrDataUri))
                    <td style="width: 82px; vertical-align: middle; text-align: center; padding: 4px;">
                        <img src="{{ $qrDataUri }}" alt="QR Verifikasi" style="width: 72px; height: 72px;">
                    </td>
                @endif
                <td style="vertical-align: middle; padding: 4px 8px; font-size: 9.5px; color: #374151;">
                    <strong style="color: #111111; font-size: 10px;">VERIFIKASI KEASLIAN DOKUMEN (QR)</strong><br>
                    Pindai QR code atau buka tautan berikut untuk memverifikasi status aktif/check-out &amp; batch setor RT/RW
                    (tanpa menampilkan NIK penuh atau foto KTP):<br>
                    <span style="color: #111111; font-weight: bold;">Kode: {{ $shortCode ?? '-' }}</span><br>
                    <span style="font-size: 8.5px; color: #4b5563; word-break: break-all;">{{ $qrUrl }}</span>
                </td>
            </tr>
        </table>
    @endif

    <div class="footer-note">
        Dokumen ini dihasilkan secara otomatis oleh aplikasi web HunianHub — {{ url('/') }}.
    </div>
</body>
</html>
