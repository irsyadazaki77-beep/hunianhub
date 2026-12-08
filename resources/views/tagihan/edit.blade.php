@extends('tagihan.layouts.app')

@section('title', 'Edit Tagihan Iuran')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h4 class="fw-bold mb-0">Edit Tagihan</h4>
                <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="alert alert-light border mb-4">
                        <div class="small text-muted">Unit & Penghuni</div>
                        <div class="fw-bold">{{ $tagihan->unit->nama_unit }} — {{ $tagihan->user->name }}</div>
                    </div>

                    <form action="{{ route('tagihan.update', $tagihan) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="periode" class="form-label fw-semibold">Periode</label>
                            <input type="text" name="periode" id="periode"
                                   value="{{ old('periode', $tagihan->periode) }}"
                                   class="form-control @error('periode') is-invalid @enderror" required>
                            @error('periode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="nominal" class="form-label fw-semibold">Nominal Iuran (Rp)</label>
                            <input type="number" name="nominal" id="nominal" min="1000" step="1000"
                                   value="{{ old('nominal', $tagihan->nominal) }}"
                                   class="form-control @error('nominal') is-invalid @enderror" required>
                            @error('nominal')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="status" class="form-label fw-semibold">Status Pembayaran</label>
                            <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="belum_bayar" @selected(old('status', $tagihan->status) === 'belum_bayar')>Belum Bayar</option>
                                <option value="menunggu_verifikasi" @selected(old('status', $tagihan->status) === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                                <option value="lunas" @selected(old('status', $tagihan->status) === 'lunas')>Lunas</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('tagihan.index') }}" class="btn btn-light">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection