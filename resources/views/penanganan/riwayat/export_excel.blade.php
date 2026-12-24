<table>
    <thead>
        <tr>
            <th>No.</th>
            <th>Tiket Laporan</th>
            <th>Unit</th>
            <th>Kategori</th>
            <th>Status Update</th>
            <th>Catatan Penanganan</th>
            <th>Admin</th>
            <th>Waktu</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($riwayats as $index => $riwayat)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $riwayat->tiketLaporan?->judul ?? '-' }}</td>
                <td>{{ $riwayat->tiketLaporan?->unit?->nama_unit ?? '-' }}</td>
                <td>{{ $riwayat->tiketLaporan?->kategori ? strtoupper($riwayat->tiketLaporan->kategori) : '-' }}</td>
                <td>{{ ucfirst($riwayat->status_update) }}</td>
                <td>{{ $riwayat->catatan }}</td>
                <td>{{ $riwayat->admin?->name ?? '-' }}</td>
                <td>{{ $riwayat->created_at?->format('d M Y H:i') ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
