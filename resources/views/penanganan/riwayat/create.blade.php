@extends('penanganan.layouts.app')

@section('title', 'Tambah Riwayat Penanganan')

@section('content')
<div class="mb-3">
    <a href="{{ route('penanganan.riwayat.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Riwayat
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Tambah Riwayat Penanganan</h5>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('penanganan.riwayat.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-3">
                        <label for="tiket_laporan_id" class="form-label fw-semibold">Tiket Laporan</label>
                        <select name="tiket_laporan_id" id="tiket_laporan_id" class="form-select" required>
                            <option value="">-- Pilih Tiket --</option>
                            @foreach ($tikets as $tiket)
                                <option value="{{ $tiket->id }}" @selected(old('tiket_laporan_id', $selectedTiketId) == $tiket->id)>
                                    #{{ $tiket->id }} — {{ $tiket->judul }} ({{ $tiket->unit?->nama_unit ?? '-' }}) [{{ ucfirst($tiket->status) }}]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="status_update" class="form-label fw-semibold">Status Update</label>
                        <select name="status_update" id="status_update" class="form-select" required>
                            <option value="pending" @selected(old('status_update') === 'pending')>Pending</option>
                            <option value="proses" @selected(old('status_update', 'proses') === 'proses')>Diproses</option>
                            <option value="selesai" @selected(old('status_update') === 'selesai')>Selesai</option>
                        </select>
                        <div class="form-text">Status tiket laporan terkait akan otomatis diperbarui mengikuti pilihan ini.</div>
                    </div>

                    <div class="mb-3">
                        <label for="catatan" class="form-label fw-semibold">Catatan Penanganan</label>
                        <textarea name="catatan" id="catatan" rows="4" class="form-control" required>{{ old('catatan') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label for="foto_hasil" class="form-label fw-semibold">Foto Hasil (Opsional)</label>
                        <input type="file" name="foto_hasil" id="foto_hasil" class="form-control" accept="image/*">
                        <div class="form-text">Format JPG, JPEG, PNG, atau WEBP (maksimal 2 MB).</div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('penanganan.riwayat.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Riwayat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
