@extends('layouts.dashboard')

@section('title', 'Tiket Laporan')
@section('page_title', 'Tiket Laporan Kerusakan')

@section('content')
<div class="saas-card overflow-hidden">
    <div class="px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-bold mb-0">Daftar Tiket Laporan</h6>
            <div class="text-muted small">Pantau laporan kendala fasilitas di lingkungan hunian.</div>
        </div>
        @if (Auth::user()->role === 'penghuni' && Auth::user()->unit_id)
            <a href="{{ route('tickets.create') }}" class="btn btn-dark btn-sm fw-semibold">
                <i class="bi bi-plus-lg me-1"></i>Buat Laporan
            </a>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-muted text-uppercase">
                <tr>
                    <th class="ps-4">Kode</th>
                    <th>Judul Laporan</th>
                    <th>Unit</th>
                    <th>Pelapor</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    <tr>
                        <td class="ps-4 fw-semibold tabular-nums">#{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}</td>
                        <td class="fw-medium">{{ $ticket->judul }}</td>
                        <td>{{ $ticket->unit->nama_unit ?? '-' }}</td>
                        <td class="text-muted small">{{ $ticket->user->name ?? '-' }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $ticket->kategori }}</span></td>
                        <td>
                            @php
                                $pillClass = match($ticket->status) {
                                    'pending' => 'status-pill-warning',
                                    'proses' => 'status-pill-info',
                                    'selesai' => 'status-pill-success',
                                    default => 'status-pill-info',
                                };
                            @endphp
                            <span class="status-pill {{ $pillClass }}">
                                <span class="dot"></span>{{ ucfirst($ticket->status) }}
                            </span>
                        </td>
                        <td class="text-muted small">{{ $ticket->created_at?->format('d M Y') }}</td>
                        <td class="text-end pe-4">
                            <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-light border btn-sm" title="Detail">
                                <i class="bi bi-eye"></i>
                            </a>
                            @if (Auth::user()->role === 'penghuni' && $ticket->user_id === Auth::id() && $ticket->status === 'pending')
                                <a href="{{ route('tickets.edit', $ticket) }}" class="btn btn-light border btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('tickets.destroy', $ticket) }}" method="POST" class="d-inline delete-ticket-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-outline-danger btn-sm btn-delete-ticket" data-title="{{ $ticket->judul }}" title="Hapus">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            Belum ada tiket laporan yang tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tickets->hasPages())
        <div class="px-4 py-3 border-top">
            {{ $tickets->links() }}
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.btn-delete-ticket').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = this.closest('.delete-ticket-form');
            const title = this.dataset.title;
            Swal.fire({
                title: 'Hapus Laporan?',
                text: `Laporan "${title}" akan dihapus permanen.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonText: 'Batal',
                confirmButtonText: 'Ya, Hapus'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
