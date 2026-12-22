@extends('layouts.dashboard')

@section('title', 'Buat Laporan')
@section('page_title', 'Buat Laporan Kerusakan')

@section('content')
<div class="mb-3">
    <a href="{{ route('tickets.index') }}" class="btn btn-light border btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Tiket
    </a>
</div>

<div class="saas-card p-4" style="max-width: 760px;">
    <h5 class="fw-bold mb-1">Formulir Pengaduan Fasilitas</h5>
    <p class="text-muted small mb-4">Laporkan kerusakan fasilitas di unit Anda agar segera ditindaklanjuti pengelola.</p>

    <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
            <label for="judul" class="form-label small fw-semibold">Judul Kendala</label>
            <input type="text" class="form-control @error('judul') is-invalid @enderror" id="judul" name="judul" value="{{ old('judul', request('judul')) }}" placeholder="Contoh: Keran air kamar mandi bocor" required>
            @error('judul')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="kategori" class="form-label small fw-semibold">Kategori</label>
            <select class="form-select @error('kategori') is-invalid @enderror" id="kategori" name="kategori" required>
                <option value="">-- Pilih Kategori --</option>
                @foreach (['air' => 'Air', 'listrik' => 'Listrik', 'wifi' => 'Wi-Fi', 'kebersihan' => 'Kebersihan', 'lainnya' => 'Lainnya'] as $val => $label)
                    <option value="{{ $val }}" @selected(old('kategori', request('kategori')) === $val)>{{ $label }}</option>
                @endforeach
            </select>
            @error('kategori')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="deskripsi" class="form-label small fw-semibold">Deskripsi Lengkap</label>
            <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" rows="4" placeholder="Jelaskan lokasi dan detail kendala..." required>{{ old('deskripsi', request('deskripsi')) }}</textarea>
            @error('deskripsi')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4">
            <label for="foto_bukti" class="form-label small fw-semibold">Foto Bukti (Opsional, Maks. 2MB)</label>
            <input type="file" class="form-control @error('foto_bukti') is-invalid @enderror" id="foto_bukti" name="foto_bukti" accept="image/*">
            @error('foto_bukti')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-dark fw-semibold px-4">
                <i class="bi bi-send me-1"></i>Kirim Laporan
            </button>
            <a href="{{ route('tickets.index') }}" class="btn btn-light border">Batal</a>
        </div>
    </form>
</div>
@endsection
