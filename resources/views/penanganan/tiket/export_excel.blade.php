<table>
    <thead>
        <tr>
            <th>No.</th>
            <th>Judul Laporan</th>
            <th>Pelapor</th>
            <th>Unit</th>
            <th>Kategori</th>
            <th>Status</th>
            <th>Jumlah Log</th>
            <th>Tanggal Lapor</th>
            <th>Update Terakhir</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($tikets as $index => $tiket)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $tiket->judul }}</td>
                <td>{{ $tiket->user?->name ?? '-' }}</td>
                <td>{{ $tiket->unit?->nama_unit ?? '-' }}</td>
                <td>{{ strtoupper($tiket->kategori) }}</td>
                <td>{{ ucfirst($tiket->status) }}</td>
                <td>{{ $tiket->riwayat_penanganans_count }}</td>
                <td>{{ $tiket->created_at?->format('d M Y H:i') ?? '-' }}</td>
                <td>{{ $tiket->updated_at?->format('d M Y H:i') ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
