<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Data Penduduk Nonpermanen RT/RW</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111111; margin: 20px; }
        .header { border-bottom: 3px solid #b8f35b; padding-bottom: 10px; margin-bottom: 14px; }
        .title { font-size: 15px; font-weight: bold; color: #111111; }
        .sub { font-size: 10px; color: #6b6b66; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #e6e6e2; padding: 6px 8px; text-align: left; }
        th { background-color: #111111; color: #ffffff; font-weight: bold; }
        .footer { margin-top: 16px; font-size: 10px; color: #6b6b66; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">REKAP DATA PENDUDUK NONPERMANEN (WAJIB LAPOR RT/RW 1x24 JAM)</div>
        <div class="sub">HunianHub &middot; Mengacu pada Permendagri No. 74 Tahun 2022 &middot; Dicetak: {{ now()->format('d M Y, H:i') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Lengkap</th>
                <th>NIK</th>
                <th>Unit / Kamar</th>
                <th>Asal Daerah</th>
                <th>Status</th>
                <th>No. HP</th>
                <th>Kontak Darurat</th>
                <th>Tgl Masuk</th>
                <th>Estimasi s.d.</th>
                <th>Status RT/RW</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($penghunis as $i => $p)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $p->name }}</td>
                    <td>{{ $p->nik ?? '-' }}</td>
                    <td>{{ $p->unit->nama_unit ?? '-' }}</td>
                    <td>{{ $p->asal_daerah ?? '-' }}</td>
                    <td>{{ $p->status_penghuni ? ucfirst($p->status_penghuni) : '-' }}</td>
                    <td>{{ $p->no_hp ?? '-' }}</td>
                    <td>{{ $p->kontak_darurat ?? '-' }}</td>
                    <td>{{ $p->tanggal_masuk?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $p->estimasi_selesai?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $p->status_lapor_rt)) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan otomatis oleh sistem HunianHub untuk keperluan pelaporan ketertiban administrasi hunian ke pengurus RT/RW setempat.
    </div>
</body>
</html>
