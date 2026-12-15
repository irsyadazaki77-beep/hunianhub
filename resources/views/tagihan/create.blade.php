@extends('tagihan.layouts.app')

@section('title', 'Tambah Tagihan Iuran')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h4 class="fw-bold mb-0">Tambah Tagihan Baru</h4>
                <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <form action="{{ route('tagihan.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="unit_id" class="form-label fw-semibold">Pilih Unit / Kamar</label>
                            <select name="unit_id" id="unit_id" class="form-select @error('unit_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Unit Terisi --</option>
                                @foreach ($units as $unit)
                                    @php $penghuni = $unit->users->first(); @endphp
                                    <option value="{{ $unit->id }}"
                                            data-nominal="{{ $unit->nominal_iuran }}"
                                            @selected(old('unit_id') == $unit->id)>
                                        {{ $unit->nama_unit }} — {{ $penghuni?->name ?? 'Tanpa Penghuni' }} (Rp {{ number_format($unit->nominal_iuran, 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                            @error('unit_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="periode" class="form-label fw-semibold">Periode</label>
                            <input type="text" name="periode" id="periode"
                                   value="{{ old('periode') }}"
                                   class="form-control @error('periode') is-invalid @enderror"
                                   placeholder="Contoh: Januari 2027" required>
                            @error('periode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="nominal" class="form-label fw-semibold">Nominal Iuran (Rp)</label>
                            <input type="number" name="nominal" id="nominal" min="1000" step="1000"
                                   value="{{ old('nominal') }}"
                                   class="form-control @error('nominal') is-invalid @enderror"
                                   placeholder="Otomatis terisi saat memilih unit" required>
                            @error('nominal')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('tagihan.index') }}" class="btn btn-light">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i> Simpan Tagihan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('unit_id')?.addEventListener('change', function () {
        const selected = this.options[this.selectedIndex];
        const nominal = selected.dataset.nominal;
        if (nominal) {
            document.getElementById('nominal').value = nominal;
        }
    });
</script>
@endpush