@extends('penanganan.layouts.app')

@section('title', 'Edit Riwayat Penanganan')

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
                <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Riwayat Penanganan #{{ $riwayat->id }}</h5>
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

                <form action="{{ route('penanganan.riwayat.update', $riwayat) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="tiket_laporan_id" class="form-label fw-semibold">Tiket Laporan</label>
                        <select name="tiket_laporan_id" id="tiket_laporan_id" class="form-select" required>
                            @foreach ($tikets as $tiket)
                                <option value="{{ $tiket->id }}" @selected(old('tiket_laporan_id', $riwayat->tiket_laporan_id) == $tiket->id)>
                                    #{{ $tiket->id }} — {{ $tiket->judul }} ({{ $tiket->unit?->nama_unit ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="status_update" class="form-label fw-semibold">Status Update</label>
                        <select name="status_update" id="status_update" class="form-select" required>
                            <option value="pending" @selected(old('status_update', $riwayat->status_update) === 'pending')>Pending</option>
                            <option value="proses" @selected(old('status_update', $riwayat->status_update) === 'proses')>Diproses</option>
                            <option value="selesai" @selected(old('status_update', $riwayat->status_update) === 'selesai')>Selesai</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="catatan" class="form-label fw-semibold">Catatan Penanganan</label>
                        <textarea name="catatan" id="catatan" rows="4" class="form-control" required>{{ old('catatan', $riwayat->catatan) }}</textarea>
                    </div>

                    @if ($riwayat->foto_hasil)
                        <div class="mb-3">
                            <div class="small fw-semibold mb-1">Foto Hasil Saat Ini:</div>
                            <img src="{{ asset('storage/' . $riwayat->foto_hasil) }}" alt="Foto hasil" class="img-thumbnail d-block mb-2" style="max-height: 180px;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="hapus_foto" value="1" id="hapus_foto">
                                <label class="form-check-label small text-danger" for="hapus_foto">Hapus foto hasil saat ini</label>
                            </div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="foto_hasil" class="form-label fw-semibold">Ganti / Upload Foto Hasil (Opsional)</label>
                        <input type="file" name="foto_hasil" id="foto_hasil" class="form-control" accept="image/*">
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('penanganan.riwayat.show', $riwayat) }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-warning text-dark fw-semibold">
                            <i class="bi bi-save me-1"></i> Perbarui Riwayat
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
