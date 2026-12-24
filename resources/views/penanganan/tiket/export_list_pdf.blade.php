<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Tiket Tracking — HunianHub</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #1c1917;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #2f5e4e;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-title {
            font-size: 17px;
            font-weight: bold;
            color: #2f5e4e;
            margin: 0;
        }
        .header-sub {
            font-size: 10px;
            color: #57534e;
            margin: 3px 0 0;
        }
        .meta {
            margin-bottom: 12px;
            font-size: 9.5px;
            color: #44403c;
        }
        .meta strong {
            color: #1c1917;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #d6d3d1;
            padding: 6px 7px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #2f5e4e;
            color: #ffffff;
            font-size: 9px;
            text-transform: uppercase;
        }
        tr:nth-child(even) td {
            background-color: #f7f6f2;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
        }
        .badge-pending { background: #fef6ec; color: #9a3412; }
        .badge-proses { background: #eef2f6; color: #334155; }
        .badge-selesai { background: #edf5f0; color: #23473b; }
        .text-center { text-align: center; }
        .footer {
            margin-top: 14px;
            font-size: 9px;
            color: #78716c;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="header-title">HunianHub — Daftar Tiket Laporan &amp; Tracking</p>
        <p class="header-sub">Sistem Manajemen Layanan Penghuni dan Pelaporan Fasilitas Permukiman (SDG 11)</p>
    </div>

    <div class="meta">
        <strong>Dicetak pada:</strong> {{ now()->format('d M Y, H:i') }} WIB &nbsp;|&nbsp;
        <strong>Total Tiket:</strong> {{ $tikets->count() }} &nbsp;|&nbsp;
        <strong>Status:</strong> {{ filled($filters['status'] ?? null) ? ucfirst($filters['status']) : 'Semua' }} &nbsp;|&nbsp;
        <strong>Kategori:</strong> {{ filled($filters['kategori'] ?? null) ? strtoupper($filters['kategori']) : 'Semua' }} &nbsp;|&nbsp;
        <strong>Unit:</strong> {{ $unitNama ?? 'Semua' }}
        @if (filled($filters['tanggal_mulai'] ?? null) || filled($filters['tanggal_selesai'] ?? null))
            &nbsp;|&nbsp;
            <strong>Periode:</strong>
            {{ $filters['tanggal_mulai'] ?: '...' }} s/d {{ $filters['tanggal_selesai'] ?: '...' }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th>Judul Laporan</th>
                <th style="width: 95px;">Pelapor</th>
                <th style="width: 75px;">Unit</th>
                <th style="width: 65px;">Kategori</th>
                <th style="width: 68px;">Status</th>
                <th class="text-center" style="width: 40px;">Log</th>
                <th style="width: 90px;">Tanggal Lapor</th>
                <th style="width: 90px;">Update Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tikets as $index => $tiket)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $tiket->judul }}</td>
                    <td>{{ $tiket->user?->name ?? '-' }}</td>
                    <td>{{ $tiket->unit?->nama_unit ?? '-' }}</td>
                    <td>{{ strtoupper($tiket->kategori) }}</td>
                    <td>
                        <span class="badge badge-{{ $tiket->status }}">
                            {{ $tiket->status === 'proses' ? 'Diproses' : ucfirst($tiket->status) }}
                        </span>
                    </td>
                    <td class="text-center">{{ $tiket->riwayat_penanganans_count }}</td>
                    <td>{{ $tiket->created_at?->format('d M Y H:i') ?? '-' }}</td>
                    <td>{{ $tiket->updated_at?->format('d M Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Tidak ada tiket laporan sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini digenerate otomatis oleh HunianHub pada {{ now()->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>
