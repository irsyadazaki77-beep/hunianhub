<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi {{ $nomorKuitansi }}</title>
    <style>
        @page { margin: 18px 24px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            margin: 0;
        }
        .wrapper {
            border: 2px solid #111111;
            border-radius: 10px;
            padding: 18px 22px;
        }
        .header-table {
            width: 100%;
            border-bottom: 3px solid #b8f35b;
            padding-bottom: 10px;
            margin-bottom: 14px;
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
        .doc-title {
            text-align: right;
        }
        .doc-title h2 {
            margin: 0;
            font-size: 15px;
            letter-spacing: 1px;
            color: #111827;
        }
        .doc-number {
            font-size: 10px;
            color: #4b5563;
            margin-top: 3px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .info-table td {
            padding: 5px 4px;
            vertical-align: top;
        }
        .label {
            width: 30%;
            color: #4b5563;
        }
        .sep {
            width: 3%;
        }
        .value {
            font-weight: bold;
            color: #111827;
        }
        .amount-box {
            background-color: #eefad5;
            border: 1px solid #a8e448;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }
        .amount-table {
            width: 100%;
        }
        .amount-label {
            font-size: 10px;
            color: #52524e;
        }
        .amount-value {
            font-size: 17px;
            font-weight: bold;
            color: #111111;
            margin-top: 2px;
        }
        .stamp {
            display: inline-block;
            border: 2px solid #16a34a;
            background-color: #e3fcef;
            color: #14532d;
            font-weight: bold;
            font-size: 13px;
            padding: 5px 14px;
            letter-spacing: 2px;
            border-radius: 6px;
        }
        .footer-table {
            width: 100%;
            margin-top: 10px;
        }
        .note {
            font-size: 9px;
            color: #6b7280;
            vertical-align: bottom;
        }
        .signature {
            text-align: center;
            width: 35%;
            font-size: 10px;
        }
        .sign-space {
            height: 36px;
        }
        .sign-line {
            border-top: 1px solid #374151;
            padding-top: 4px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <table class="header-table">
            <tr>
                <td>
                    <div class="brand">HunianHub</div>
                    <div class="subtitle">Sistem Manajemen Layanan Penghuni &amp; Fasilitas Permukiman (SDG 11)</div>
                </td>
                <td class="doc-title">
                    <h2>KUITANSI PEMBAYARAN</h2>
                    <div class="doc-number">No: {{ $nomorKuitansi }}</div>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr>
                <td class="label">Sudah Diterima Dari</td>
                <td class="sep">:</td>
                <td class="value">{{ $tagihan->user->name }}</td>
            </tr>
            <tr>
                <td class="label">Unit / Kamar</td>
                <td class="sep">:</td>
                <td class="value">{{ $tagihan->unit->nama_unit }} ({{ ucfirst($tagihan->unit->tipe) }})</td>
            </tr>
            <tr>
                <td class="label">No. HP Penghuni</td>
                <td class="sep">:</td>
                <td>{{ $tagihan->user->no_hp ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Untuk Pembayaran</td>
                <td class="sep">:</td>
                <td class="value">Iuran Bulanan Periode {{ $tagihan->periode }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal Verifikasi / Bayar</td>
                <td class="sep">:</td>
                <td>{{ $tagihan->tanggal_bayar ? $tagihan->tanggal_bayar->format('d M Y, H:i') : '-' }}</td>
            </tr>
        </table>

        <div class="amount-box">
            <table class="amount-table">
                <tr>
                    <td>
                        <div class="amount-label">Jumlah Pembayaran</div>
                        <div class="amount-value">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <span class="stamp">LUNAS</span>
                    </td>
                </tr>
            </table>
        </div>

        <table class="footer-table">
            <tr>
                <td class="note">
                    Dicetak otomatis melalui sistem HunianHub pada {{ $dicetakPada->format('d M Y, H:i') }}.<br>
                    Simpan kuitansi ini sebagai bukti pembayaran iuran yang sah.
                </td>
                <td class="signature">
                    <div>Pengelola HunianHub,</div>
                    <div class="sign-space"></div>
                    <div class="sign-line">Admin / Pengelola</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>