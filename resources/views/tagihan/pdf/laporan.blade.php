<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Tagihan Iuran — {{ $periode }}</title>
    <style>
        @page { margin: 24px 28px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1f2937;
            margin: 0;
        }
        .header {
            border-bottom: 3px solid #b8f35b;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header table {
            width: 100%;
        }
        .brand {
            font-size: 18px;
            font-weight: bold;
            color: #111111;
        }
        .subtitle {
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }
        .report-title {
            text-align: right;
        }
        .report-title h2 {
            margin: 0;
            font-size: 14px;
            color: #111827;
        }
        .meta {
            font-size: 9px;
            color: #4b5563;
            margin-top: 3px;
        }
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 16px -8px;
        }
        .summary-card {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 8px 10px;
            background-color: #f9fafb;
            width: 25%;
        }
        .summary-label {
            font-size: 8.5px;
            color: #6b7280;
            margin-bottom: 3px;
        }
        .summary-value {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
        }
        .text-primary { color: #111111; }
        .text-success { color: #14532d; }
        .text-danger { color: #991b1b; }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .data-table th {
            background-color: #111111;
            color: #ffffff;
            text-align: left;
            padding: 7px 6px;
            font-size: 9.5px;
            border: 1px solid #111111;
        }
        .data-table td {
            padding: 6px;
            border: 1px solid #e6e6e2;
            vertical-align: top;
        }
        .data-table tbody tr:nth-child(even) {
            background-color: #f6f6f3;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 999px;
            font-size: 8.5px;
            font-weight: bold;
        }
        .badge-lunas { background-color: #e3fcef; color: #14532d; }
        .badge-menunggu { background-color: #ece8ff; color: #4c1d95; }
        .badge-belum { background-color: #fee2e2; color: #991b1b; }
        .tfoot-row td {
            font-weight: bold;
            background-color: #eefad5;
            border-top: 2px solid #111111;
        }
        .footer-table {
            width: 100%;
            margin-top: 16px;
        }
        .sign-box {
            width: 34%;
            text-align: center;
        }
        .sign-space { height: 42px; }
        .sign-line {
            border-top: 1px solid #374151;
            padding-top: 4px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <div class="brand">HunianHub</div>
                    <div class="subtitle">Sistem Manajemen Layanan Penghuni &amp; Fasilitas Permukiman (SDG 11)</div>
                </td>
                <td class="report-title">
                    <h2>LAPORAN REKAP TAGIHAN IURAN</h2>
                    <div class="meta">
                        Periode: <strong>{{ $periode }}</strong>
                        @if ($statusFilter)
                            | Status: <strong>{{ str_replace('_', ' ', ucfirst($statusFilter)) }}</strong>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <div class="summary-label">Total Tagihan ({{ $ringkasan['jumlah_tagihan'] }} data)</div>
                <div class="summary-value text-primary">Rp {{ number_format($ringkasan['total_nominal'], 0, ',', '.') }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Sudah Lunas ({{ $ringkasan['jumlah_lunas'] }} data)</div>
                <div class="summary-value text-success">Rp {{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Belum Lunas ({{ $ringkasan['jumlah_belum_bayar'] + $ringkasan['jumlah_menunggu'] }} data)</div>
                <div class="summary-value text-danger">Rp {{ number_format($ringkasan['total_belum_lunas'], 0, ',', '.') }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Realisasi Pembayaran</div>
                <div class="summary-value">{{ $ringkasan['persentase_lunas'] }}%</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 16%;">Unit / Kamar</th>
                <th style="width: 22%;">Penghuni</th>
                <th style="width: 15%;">Periode</th>
                <th style="width: 15%;" class="text-right">Nominal</th>
                <th style="width: 14%;" class="text-center">Status</th>
                <th style="width: 13%;">Tgl Bayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tagihans as $tagihan)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>
                        <strong>{{ $tagihan->unit->nama_unit }}</strong><br>
                        <span style="font-size: 8.5px; color: #6b7280;">{{ ucfirst($tagihan->unit->tipe) }}</span>
                    </td>
                    <td>{{ $tagihan->user->name }}</td>
                    <td>{{ $tagihan->periode }}</td>
                    <td class="text-right">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</td>
                    <td class="text-center">
                        @if ($tagihan->status === 'lunas')
                            <span class="badge badge-lunas">Lunas</span>
                        @elseif ($tagihan->status === 'menunggu_verifikasi')
                            <span class="badge badge-menunggu">Menunggu</span>
                        @else
                            <span class="badge badge-belum">Belum Bayar</span>
                        @endif
                    </td>
                    <td>{{ $tagihan->tanggal_bayar ? $tagihan->tanggal_bayar->format('d/m/Y') : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 18px; color: #6b7280;">
                        Tidak ada data tagihan pada periode/filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($tagihans->isNotEmpty())
            <tfoot>
                <tr class="tfoot-row">
                    <td colspan="4" class="text-right">Total Nominal Tagihan</td>
                    <td class="text-right">Rp {{ number_format($ringkasan['total_nominal'], 0, ',', '.') }}</td>
                    <td colspan="2" class="text-center">Lunas: {{ $ringkasan['jumlah_lunas'] }} / {{ $ringkasan['jumlah_tagihan'] }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <table class="footer-table">
        <tr>
            <td style="vertical-align: bottom; font-size: 9px; color: #6b7280;">
                Dicetak pada: {{ $dicetakPada->format('d M Y, H:i') }}<br>
                Dicetak oleh: {{ $dicetakOleh }}
            </td>
            <td class="sign-box">
                <div>Mengetahui, Pengelola HunianHub</div>
                <div class="sign-space"></div>
                <div class="sign-line">{{ $dicetakOleh }}</div>
            </td>
        </tr>
    </table>
</body>
</html>