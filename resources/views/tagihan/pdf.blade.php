<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi Tagihan #{{ str_pad((string) $tagihan->id, 4, '0', STR_PAD_LEFT) }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1c1917;
            font-size: 13px;
            margin: 24px;
        }
        .header {
            border-bottom: 2px solid #2f5e4e;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .brand {
            font-size: 20px;
            font-weight: bold;
            color: #2f5e4e;
        }
        .sub {
            font-size: 11px;
            color: #57534e;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e2dc;
            text-align: left;
        }
        th {
            width: 35%;
            color: #57534e;
            font-weight: normal;
        }
        .amount {
            font-size: 16px;
            font-weight: bold;
            color: #2f5e4e;
        }
        .stamp {
            display: inline-block;
            padding: 6px 14px;
            border: 2px solid #2f5e4e;
            color: #2f5e4e;
            font-weight: bold;
            text-transform: uppercase;
            border-radius: 4px;
        }
        .stamp-pending {
            border-color: #c2410c;
            color: #c2410c;
        }
        .footer {
            margin-top: 32px;
            font-size: 11px;
            color: #78716c;
            border-top: 1px dashed #d6d3cd;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">HunianHub</div>
        <div class="sub">Sistem Manajemen Layanan Penghuni &amp; Fasilitas Permukiman (SDG 11)</div>
    </div>

    <div class="title">Kuitansi Pembayaran Iuran #{{ str_pad((string) $tagihan->id, 4, '0', STR_PAD_LEFT) }}</div>

    <table>
        <tr>
            <th>Unit / Kamar</th>
            <td><strong>{{ $tagihan->unit->nama_unit }}</strong> ({{ ucfirst($tagihan->unit->tipe) }})</td>
        </tr>
        <tr>
            <th>Nama Penghuni</th>
            <td>{{ $tagihan->user->name }}</td>
        </tr>
        <tr>
            <th>Periode Tagihan</th>
            <td>{{ $tagihan->periode }}</td>
        </tr>
        <tr>
            <th>Nominal</th>
            <td class="amount">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Status Pembayaran</th>
            <td>
                @if ($tagihan->status === 'lunas')
                    <span class="stamp">LUNAS</span>
                @elseif ($tagihan->status === 'menunggu_verifikasi')
                    <span class="stamp stamp-pending">MENUNGGU VERIFIKASI</span>
                @else
                    <span class="stamp stamp-pending">BELUM BAYAR</span>
                @endif
            </td>
        </tr>
        <tr>
            <th>Tanggal Bayar</th>
            <td>{{ $tagihan->tanggal_bayar ? $tagihan->tanggal_bayar->format('d M Y, H:i') : '-' }}</td>
        </tr>
    </table>

    <div class="footer">
        Dicetak otomatis melalui HunianHub pada {{ now()->format('d M Y, H:i') }}.
    </div>
</body>
</html>
