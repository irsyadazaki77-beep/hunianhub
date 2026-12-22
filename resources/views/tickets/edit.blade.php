@extends('layouts.dashboard')

@section('title', 'Edit Laporan')
@section('page_title', 'Edit Laporan #' . str_pad($ticket->id, 4, '0', STR_PAD_LEFT))

@section('content')
<div class="mb-3">
    <a href="{{ route('tickets.index') }}" class="btn btn-light border btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Tiket
    </a>
</div>

<div class="saas-card p-4" style="max-width: 760px;">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
        <div>
            <h5 class="fw-bold mb-0">Perbarui Laporan #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}</h5>
            <div class="text-muted small">Hanya laporan berstatus Pending yang dapat diubah.</div>
        </div>
        <span class="status-pill status-pill-warning"><span class="dot"></span>Pending</span>
    </div>

    <form action="{{ route('tickets.update', $ticket) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label for="judul" class="form-label small fw-semibold">Judul Kendala</label>
            <input type="text" class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul" value="{{ old('judul', $ticket->judul) }}" required>
            @error('judul')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="kategori" class="form-label small fw-semibold">Kategori</label>
            <select class="form-select @error('kategori') is-invalid @enderror" id="kategori" name="kategori" required>
                @foreach (['air' => 'Air', 'listrik' => 'Listrik', 'wifi' => 'Wi-Fi', 'kebersihan' => 'Kebersihan', 'lainnya' => 'Lainnya'] as $val => $label)
                    <option value="{{ $val }}" @selected(old('kategori', $ticket->kategori) === $val)>{{ $label }}</option>
                @endforeach
            </select>
            @error('kategori')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="deskripsi" class="form-label small fw-semibold">Deskripsi Lengkap</label>
            <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" rows="4" required>{{ old('deskripsi', $ticket->deskripsi) }}</textarea>
            @error('deskripsi')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="foto_bukti" class="form-label small fw-semibold">Ganti Foto Bukti (Opsional)</label>
            <input type="file" class="form-control @error('foto_bukti') is-invalid @enderror" id="foto_bukti" name="foto_bukti" accept="image/*">
            @error('foto_bukti')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            @if ($ticket->foto_bukti)
                <div class="mt-2">
                    <img src="{{ route('tickets.photo', $ticket) }}" alt="Foto Bukti" class="rounded border" style="max-height: 160px;">
                    <a class="d-block mt-2 small" href="{{ route('tickets.photo', $ticket) }}" target="_blank" rel="noopener">Lihat foto saat ini</a>
                </div>
            @endif
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-dark fw-semibold px-4">Simpan Perubahan</button>
            <a href="{{ route('tickets.index') }}" class="btn btn-light border">Batal</a>
        </div>
    </form>
</div>
@endsection
