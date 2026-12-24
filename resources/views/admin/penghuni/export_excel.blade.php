<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Lengkap</th>
            <th>Email</th>
            <th>No. HP</th>
            <th>Unit / Kamar</th>
            <th>NIK</th>
            <th>Asal Daerah</th>
            <th>Status Penghuni</th>
            <th>Kontak Darurat</th>
            <th>Tanggal Masuk</th>
            <th>Estimasi Selesai</th>
            <th>Status Lapor RT/RW</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($penghunis as $index => $p)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $p->name }}</td>
                <td>{{ $p->email }}</td>
                <td>{{ $p->no_hp ? "'".$p->no_hp : '-' }}</td>
                <td>{{ $p->unit?->nama_unit ?? '-' }}</td>
                <td>{{ $p->nik ? "'".$p->nik : '-' }}</td>
                <td>{{ $p->asal_daerah ?? '-' }}</td>
                <td>{{ $p->status_penghuni ? ucfirst($p->status_penghuni) : '-' }}</td>
                <td>{{ $p->kontak_darurat ?? '-' }}</td>
                <td>{{ $p->tanggal_masuk?->format('Y-m-d') ?? '-' }}</td>
                <td>{{ $p->estimasi_selesai?->format('Y-m-d') ?? '-' }}</td>
                <td>{{ strtoupper(str_replace('_', ' ', $p->status_lapor_rt)) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
