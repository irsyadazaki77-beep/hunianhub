@extends('penanganan.layouts.app')

@section('title', 'Detail Riwayat Penanganan #' . $riwayat->id)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('penanganan.riwayat.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Riwayat
    </a>

    @if ($riwayat->tiketLaporan)
        <a href="{{ route('penanganan.tiket.show', $riwayat->tiketLaporan) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-ticket-detailed me-1"></i> Lihat Tiket Terkait
        </a>
    @endif
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Detail Riwayat Penanganan #{{ $riwayat->id }}</h5>
        @if ($riwayat->status_update === 'pending')
            <span class="status-pill status-pill-warning"><span class="dot"></span>Pending</span>
        @elseif ($riwayat->status_update === 'proses')
            <span class="status-pill status-pill-info"><span class="dot"></span>Diproses</span>
        @else
            <span class="status-pill status-pill-success"><span class="dot"></span>Selesai</span>
        @endif
    </div>
    <div class="card-body">
        <dl class="row">
            <dt class="col-sm-3 text-muted">Tiket Laporan</dt>
            <dd class="col-sm-9 fw-semibold">{{ $riwayat->tiketLaporan?->judul ?? '-' }}</dd>

            <dt class="col-sm-3 text-muted">Unit</dt>
            <dd class="col-sm-9">{{ $riwayat->tiketLaporan?->unit?->nama_unit ?? '-' }}</dd>

            <dt class="col-sm-3 text-muted">Pelapor Tiket</dt>
            <dd class="col-sm-9">{{ $riwayat->tiketLaporan?->user?->name ?? '-' }}</dd>

            <dt class="col-sm-3 text-muted">Ditangani Oleh</dt>
            <dd class="col-sm-9">{{ $riwayat->admin?->name ?? '-' }}</dd>

            <dt class="col-sm-3 text-muted">Waktu Catat</dt>
            <dd class="col-sm-9">{{ $riwayat->created_at?->format('d M Y, H:i') }}</dd>

            <dt class="col-sm-3 text-muted">Catatan Penanganan</dt>
            <dd class="col-sm-9">{{ $riwayat->catatan }}</dd>
        </dl>

        @if ($riwayat->foto_hasil)
            <hr>
            <div class="small fw-semibold mb-2">Foto Hasil Penanganan:</div>
            <img src="{{ asset('storage/' . $riwayat->foto_hasil) }}" alt="Foto hasil"
                 class="img-fluid rounded border d-block mb-2" style="max-height: 360px; cursor: zoom-in;"
                 data-lightbox-src="{{ asset('storage/' . $riwayat->foto_hasil) }}"
                 data-lightbox-title="Foto Hasil Penanganan #{{ $riwayat->id }}">
            <button type="button" class="btn btn-sm btn-outline-primary"
                    data-lightbox-src="{{ asset('storage/' . $riwayat->foto_hasil) }}"
                    data-lightbox-title="Foto Hasil Penanganan #{{ $riwayat->id }}">
                <i class="bi bi-zoom-in me-1"></i> Lihat Ukuran Penuh
            </button>
        @endif
    </div>

    @if (auth()->user()->role === 'admin')
        <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <a href="{{ route('penanganan.riwayat.edit', $riwayat) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-pencil me-1"></i> Edit
            </a>
            <form action="{{ route('penanganan.riwayat.destroy', $riwayat) }}" method="POST" class="form-confirm" data-title="Hapus Riwayat?" data-text="Catatan riwayat ini akan dihapus permanen." data-confirm-text="Ya, Hapus">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i> Hapus
                </button>
            </form>
        </div>
    @endif
</div>

@include('penanganan.partials.photo_lightbox')
@endsection
