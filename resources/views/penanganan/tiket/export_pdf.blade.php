<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Tracking Tiket #{{ $tiket->id }} — HunianHub</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1c1917;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 3px solid #b8f35b;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header-title {
            font-size: 17px;
            font-weight: bold;
            color: #111111;
            margin: 0;
        }
        .header-sub {
            font-size: 10px;
            color: #6b6b66;
            margin: 3px 0 0;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #111111;
            margin: 16px 0 8px;
            border-bottom: 1px solid #e6e6e2;
            padding-bottom: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .info-table td {
            padding: 5px 8px;
            vertical-align: top;
            border-bottom: 1px solid #efefea;
        }
        .info-table td.label {
            width: 150px;
            color: #6b6b66;
            font-weight: bold;
        }
        .step-table td {
            width: 33.33%;
            text-align: center;
            padding: 8px;
            border: 1px solid #e6e6e2;
        }
        .step-active {
            background-color: #eefad5;
            border-color: #111111 !important;
            color: #111111;
        }
        .step-inactive {
            background-color: #f6f6f3;
            color: #6b6b66;
        }
        .log-table th, .log-table td {
            border: 1px solid #e6e6e2;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        .log-table th {
            background-color: #111111;
            color: #ffffff;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        .log-table tr:nth-child(even) td {
            background-color: #f6f6f3;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: bold;
        }
        .badge-pending { background: #fff0e6; color: #9a3412; }
        .badge-proses { background: #ece8ff; color: #4c1d95; }
        .badge-selesai { background: #e3fcef; color: #14532d; }
        .text-center { text-align: center; }
        .footer {
            margin-top: 20px;
            font-size: 9.5px;
            color: #78716c;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $statusMap = ['pending' => 0, 'proses' => 1, 'selesai' => 2];
        $currentStep = $statusMap[$tiket->status] ?? 0;
        $riwayatProses = $tiket->riwayatPenanganans->where('status_update', 'proses')->sortBy('created_at')->first();
        $riwayatSelesai = $tiket->riwayatPenanganans->where('status_update', 'selesai')->sortBy('created_at')->first();
    @endphp

    <div class="header">
        <p class="header-title">HunianHub — Bukti Tracking Tiket #{{ $tiket->id }}</p>
        <p class="header-sub">Laporan Detail &amp; Riwayat Penanganan Fasilitas Permukiman (SDG 11)</p>
    </div>

    <div class="section-title">1. Informasi Tiket Laporan</div>
    <table class="info-table">
        <tr>
            <td class="label">ID Tiket</td>
            <td>#{{ $tiket->id }}</td>
        </tr>
        <tr>
            <td class="label">Judul Laporan</td>
            <td><strong>{{ $tiket->judul }}</strong></td>
        </tr>
        <tr>
            <td class="label">Status Saat Ini</td>
            <td>
                <span class="badge badge-{{ $tiket->status }}">
                    {{ $tiket->status === 'proses' ? 'Diproses' : ucfirst($tiket->status) }}
                </span>
            </td>
        </tr>
        <tr>
            <td class="label">Kategori</td>
            <td>{{ strtoupper($tiket->kategori) }}</td>
        </tr>
        <tr>
            <td class="label">Unit / Kamar</td>
            <td>{{ $tiket->unit?->nama_unit ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Pelapor</td>
            <td>{{ $tiket->user?->name ?? '-' }} ({{ $tiket->user?->no_hp ?? '-' }})</td>
        </tr>
        <tr>
            <td class="label">Tanggal Dilaporkan</td>
            <td>{{ $tiket->created_at?->format('d M Y, H:i') ?? '-' }} WIB</td>
        </tr>
        <tr>
            <td class="label">Update Terakhir</td>
            <td>{{ $tiket->updated_at?->format('d M Y, H:i') ?? '-' }} WIB</td>
        </tr>
        <tr>
            <td class="label">Deskripsi</td>
            <td>{{ $tiket->deskripsi }}</td>
        </tr>
    </table>

    <div class="section-title">2. Tahapan Progress Penanganan</div>
    <table class="step-table">
        <tr>
            <td class="{{ $currentStep >= 0 ? 'step-active' : 'step-inactive' }}">
                <strong>1. Dilaporkan / Pending</strong><br>
                <span>{{ $tiket->created_at?->format('d M Y, H:i') ?? '-' }}</span>
            </td>
            <td class="{{ $currentStep >= 1 ? 'step-active' : 'step-inactive' }}">
                <strong>2. Sedang Diproses</strong><br>
                <span>{{ $riwayatProses?->created_at?->format('d M Y, H:i') ?? '-' }}</span>
            </td>
            <td class="{{ $currentStep >= 2 ? 'step-active' : 'step-inactive' }}">
                <strong>3. Selesai</strong><br>
                <span>{{ $riwayatSelesai?->created_at?->format('d M Y, H:i') ?? '-' }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">3. Riwayat Penanganan ({{ $tiket->riwayatPenanganans->count() }} catatan)</div>
    <table class="log-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="width: 80px;">Status</th>
                <th>Catatan Penanganan</th>
                <th style="width: 110px;">Admin</th>
                <th style="width: 105px;">Waktu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tiket->riwayatPenanganans as $index => $riwayat)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <span class="badge badge-{{ $riwayat->status_update }}">
                            {{ $riwayat->status_update === 'proses' ? 'Diproses' : ucfirst($riwayat->status_update) }}
                        </span>
                    </td>
                    <td>{{ $riwayat->catatan }}</td>
                    <td>{{ $riwayat->admin?->name ?? '-' }}</td>
                    <td>{{ $riwayat->created_at?->format('d M Y, H:i') ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Belum ada riwayat penanganan untuk tiket ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis oleh HunianHub pada {{ now()->format('d/m/Y H:i') }} WIB.
    </div>
</body>
</html>
