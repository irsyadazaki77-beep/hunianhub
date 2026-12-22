@extends('layouts.dashboard')

@section('title', 'Detail Laporan')
@section('page_title', 'Detail Laporan #' . str_pad($ticket->id, 4, '0', STR_PAD_LEFT))

@section('content')
<div class="mb-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
    <a href="{{ route('tickets.index') }}" class="btn btn-light border btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Tiket
    </a>
    @if (Auth::user()?->role === 'admin')
        <a href="{{ route('penanganan.tiket.show', $ticket) }}" class="btn btn-primary btn-sm fw-semibold">
            <i class="bi bi-activity me-1"></i>Kelola Status &amp; Penanganan
        </a>
    @endif
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="saas-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pb-3 border-bottom">
                <div>
                    <span class="text-muted small">Tiket #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}</span>
                    <h5 class="fw-bold mb-1 text-break">{{ $ticket->judul }}</h5>
                    <div class="text-muted small">
                        <i class="bi bi-building me-1"></i>{{ $ticket->unit->nama_unit ?? '-' }} &middot;
                        <i class="bi bi-person me-1"></i>{{ $ticket->user->name ?? '-' }} &middot;
                        {{ $ticket->created_at?->format('d M Y, H:i') }}
                    </div>
                </div>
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
            </div>

            <div class="mb-3">
                <span class="badge bg-light text-dark border text-uppercase">{{ $ticket->kategori }}</span>
            </div>

            <h6 class="fw-semibold small text-muted text-uppercase">Deskripsi Kendala</h6>
            <p class="mb-0 text-break" style="white-space: pre-line;">{{ $ticket->deskripsi }}</p>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="saas-card p-4 h-100">
            <h6 class="fw-bold mb-3">Foto Bukti Kerusakan</h6>
            @if ($ticket->foto_bukti)
                @include('tickets._photo_viewer')
                <a class="ticket-zoom" data-ticket-zoom href="{{ route('tickets.photo', $ticket) }}" aria-label="Perbesar foto bukti">
                    <img src="{{ route('tickets.photo', $ticket) }}" alt="Foto bukti kerusakan">
                    <span><i class="bi bi-arrows-fullscreen me-1"></i>Perbesar</span>
                </a>
                <a href="{{ route('tickets.download', $ticket) }}" class="btn btn-sm btn-outline-dark mt-3">
                    <i class="bi bi-download me-1"></i>Unduh foto
                </a>
            @else
                <div class="border rounded-3 bg-light p-5 text-center text-muted">
                    <i class="bi bi-image fs-2 d-block mb-2"></i>
                    <span class="small">Tidak ada foto bukti yang dilampirkan.</span>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Progres & Riwayat Penanganan (terintegrasi langsung untuk Penghuni & Admin) -->
<div class="saas-card p-4">
    <h6 class="fw-bold mb-3">
        <i class="bi bi-clock-history text-primary me-2"></i>Riwayat Progres Penanganan ({{ $ticket->riwayatPenanganans->count() }})
    </h6>
    @if ($ticket->riwayatPenanganans->isEmpty())
        <div class="text-muted small py-3">
            Belum ada pembaruan penanganan dari pengelola. Status saat ini masih <strong>Pending</strong>.
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach ($ticket->riwayatPenanganans as $log)
                <div class="list-group-item px-0 py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="d-flex align-items-center gap-2">
                            @php
                                $logClass = match($log->status_update) {
                                    'pending' => 'status-pill-warning',
                                    'proses' => 'status-pill-info',
                                    'selesai' => 'status-pill-success',
                                    default => 'status-pill-info',
                                };
                            @endphp
                            <span class="status-pill {{ $logClass }}">
                                <span class="dot"></span>{{ ucfirst($log->status_update) }}
                            </span>
                            <span class="small fw-semibold">{{ $log->admin->name ?? 'Pengelola' }}</span>
                        </div>
                        <span class="text-muted small">{{ $log->created_at?->format('d M Y, H:i') }}</span>
                    </div>
                    <p class="small text-muted mb-0">{{ $log->catatan }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
