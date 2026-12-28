@extends('layouts.dashboard')

@section('title', 'Detail Laporan')
@section('page_title', 'Detail Laporan ' . ($ticket->nomor_tiket ?? '-'))

@section('content')

{{-- Navigasi halaman --}}
<div class="mb-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">

    <a href="{{ route('tickets.index') }}"
    class="btn btn-light border btn-sm">

        <i class="bi bi-arrow-left me-1"></i>
        Kembali ke Daftar Tiket

    </a>

    {{-- Akses pengelolaan khusus admin --}}
    @if (Auth::user()?->role === 'admin')

        <a href="{{ route('penanganan.tiket.show', $ticket) }}"
           class="btn btn-primary btn-sm fw-semibold">

            <i class="bi bi-activity me-1"></i>
            Kelola Status &amp; Penanganan

        </a>

    @endif

</div>

<div class="row g-4 mb-4">

    {{-- Detail informasi tiket --}}
    <div class="col-lg-7">

        <div class="saas-card p-4 h-100">

            <div class="d-flex justify-content-between align-items-start gap-2 mb-3 pb-3 border-bottom">

                <div>

                    {{-- Nomor referensi tiket otomatis --}}
                    <div class="text-muted small mb-2">

                        <i class="bi bi-ticket-perforated me-1"></i>

                        Nomor Tiket:

                        <x-ticket-number
                            :ticket="$ticket"
                            class="fw-semibold text-dark"
                        />

                    </div>

                    {{-- Judul laporan --}}
                    <h5 class="fw-bold mb-1 text-break">

                        {{ $ticket->judul }}

                    </h5>

                    {{-- Informasi unit, pelapor, dan tanggal --}}
                    <div class="text-muted small">

                        <i class="bi bi-building me-1"></i>
                        {{ $ticket->unit->nama_unit ?? '-' }}

                        &middot;

                        <i class="bi bi-person me-1"></i>
                        {{ $ticket->user->name ?? '-' }}

                        &middot;

                        {{ $ticket->created_at?->format('d M Y, H:i') }}

                    </div>

                </div>

                {{-- Status tiket --}}
                @php
                    $pillClass = match ($ticket->status) {
                        'pending' => 'status-pill-warning',
                        'proses' => 'status-pill-info',
                        'selesai' => 'status-pill-success',
                        default => 'status-pill-info',
                    };
                @endphp

                <span class="status-pill {{ $pillClass }}">

                    <span class="dot"></span>
                    {{ ucfirst($ticket->status) }}

                </span>

            </div>

            {{-- Kategori dan tingkat urgensi laporan --}}
<div class="mb-3 d-flex flex-wrap align-items-center gap-2">

    {{-- Kategori laporan --}}
    <span class="badge bg-light text-dark border text-uppercase">
        {{ $ticket->kategori }}
    </span>

    {{-- FITUR 04: Badge tingkat urgensi --}}
    <x-ticket-urgency-badge :value="$ticket->urgensi" />

</div>

            {{-- Deskripsi laporan --}}
            <h6 class="fw-semibold small text-muted text-uppercase">

                Deskripsi Kendala

            </h6>

            <p class="mb-0 text-break"
            style="white-space: pre-line;">{{ $ticket->deskripsi }}</p>

        </div>

    </div>

    {{-- Foto bukti kerusakan --}}
    <div class="col-lg-5">

        <div class="saas-card p-4 h-100">

            {{-- Menghitung total foto --}}
            @php
                $jumlahFoto = ($ticket->foto_bukti ? 1 : 0)
                    + count($ticket->foto_tambahan ?? []);
            @endphp

            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">

                <h6 class="fw-bold mb-0">

                    Foto Bukti Kerusakan

                </h6>

                <span class="badge bg-light text-dark border">

                    {{ $jumlahFoto }} Foto

                </span>

            </div>

            {{-- Foto utama --}}
            @if ($ticket->foto_bukti)

                @include('tickets._photo_viewer')

                <div class="small fw-semibold text-muted mb-2">

                    Foto Utama

                </div>

                <a class="ticket-zoom"
                   data-ticket-zoom
                   href="{{ route('tickets.photo', $ticket) }}"
                   aria-label="Perbesar foto bukti">

                    <img
                        src="{{ route('tickets.photo', $ticket) }}"
                        alt="Foto bukti kerusakan"
                    >

                    <span>

                        <i class="bi bi-arrows-fullscreen me-1"></i>
                        Perbesar

                    </span>

                </a>

                {{-- Unduh foto utama --}}
                <a href="{{ route('tickets.download', $ticket) }}"
                   class="btn btn-sm btn-outline-dark mt-3">

                    <i class="bi bi-download me-1"></i>
                    Unduh foto utama

                </a>

            @else

                <div class="border rounded-3 bg-light p-5 text-center text-muted">

                    <i class="bi bi-image fs-2 d-block mb-2"></i>

                    <span class="small">

                        Tidak ada foto utama yang dilampirkan.

                    </span>

                </div>

            @endif

            {{-- FITUR 03: Galeri foto bukti tambahan --}}
            <x-ticket-extra-photo-gallery :ticket="$ticket" />

        </div>

    </div>

</div>

{{-- Integrasi riwayat progres penanganan --}}
<div class="saas-card p-4">

    <h6 class="fw-bold mb-3">

        <i class="bi bi-clock-history text-primary me-2"></i>

        Riwayat Progres Penanganan
        ({{ $ticket->riwayatPenanganans->count() }})

    </h6>

    @if ($ticket->riwayatPenanganans->isEmpty())

        <div class="text-muted small py-3">

            Belum ada riwayat penanganan dari pengelola.

            Status laporan saat ini:

            <strong>{{ ucfirst($ticket->status) }}</strong>.

        </div>

    @else

        <div class="list-group list-group-flush">

            @foreach ($ticket->riwayatPenanganans as $log)

                <div class="list-group-item px-0 py-3">

                    <div class="d-flex justify-content-between align-items-center mb-1">

                        <div class="d-flex align-items-center gap-2">

                            @php
                                $logClass = match ($log->status_update) {
                                    'pending' => 'status-pill-warning',
                                    'proses' => 'status-pill-info',
                                    'selesai' => 'status-pill-success',
                                    default => 'status-pill-info',
                                };
                            @endphp

                            <span class="status-pill {{ $logClass }}">

                                <span class="dot"></span>

                                {{ ucfirst($log->status_update) }}

                            </span>

                            <span class="small fw-semibold">

                                {{ $log->admin->name ?? 'Pengelola' }}

                            </span>

                        </div>

                        <span class="text-muted small">

                            {{ $log->created_at?->format('d M Y, H:i') }}

                        </span>

                    </div>

                    <p class="small text-muted mb-0">

                        {{ $log->catatan }}

                    </p>

                </div>

            @endforeach

        </div>

    @endif

</div>

@endsection
