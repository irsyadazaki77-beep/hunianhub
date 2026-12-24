<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Riwayat Penanganan — HunianHub</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5px;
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
            font-size: 10px;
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
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #2f5e4e;
            color: #ffffff;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        tr:nth-child(even) td {
            background-color: #f7f6f2;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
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
        <p class="header-title">HunianHub — Laporan Riwayat Penanganan</p>
        <p class="header-sub">Sistem Manajemen Layanan Penghuni dan Pelaporan Fasilitas Permukiman (SDG 11)</p>
    </div>

    <div class="meta">
        <strong>Dicetak pada:</strong> {{ now()->format('d M Y, H:i') }} WIB &nbsp;|&nbsp;
        <strong>Total Catatan:</strong> {{ $riwayats->count() }} &nbsp;|&nbsp;
        <strong>Filter Status:</strong> {{ filled($filters['status_update'] ?? null) ? ucfirst($filters['status_update']) : 'Semua' }} &nbsp;|&nbsp;
        <strong>Filter Unit:</strong> {{ $unitNama ?? 'Semua' }}
        @if (filled($filters['tanggal_mulai'] ?? null) || filled($filters['tanggal_selesai'] ?? null))
            &nbsp;|&nbsp;
            <strong>Periode:</strong>
            {{ $filters['tanggal_mulai'] ?: '...' }} s/d {{ $filters['tanggal_selesai'] ?: '...' }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="width: 155px;">Tiket Laporan</th>
                <th style="width: 80px;">Unit</th>
                <th style="width: 65px;">Kategori</th>
                <th style="width: 75px;">Status</th>
                <th>Catatan Penanganan</th>
                <th style="width: 95px;">Admin</th>
                <th style="width: 95px;">Waktu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($riwayats as $index => $riwayat)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $riwayat->tiketLaporan?->judul ?? '-' }}</td>
                    <td>{{ $riwayat->tiketLaporan?->unit?->nama_unit ?? '-' }}</td>
                    <td>{{ $riwayat->tiketLaporan?->kategori ? strtoupper($riwayat->tiketLaporan->kategori) : '-' }}</td>
                    <td>
                        <span class="badge badge-{{ $riwayat->status_update }}">
                            {{ $riwayat->status_update === 'proses' ? 'Diproses' : ucfirst($riwayat->status_update) }}
                        </span>
                    </td>
                    <td>{{ $riwayat->catatan }}</td>
                    <td>{{ $riwayat->admin?->name ?? '-' }}</td>
                    <td>{{ $riwayat->created_at?->format('d M Y H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Tidak ada data riwayat penanganan sesuai filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini digenerate otomatis oleh HunianHub pada {{ now()->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>
