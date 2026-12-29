@extends('layouts.dashboard')

@section('title', 'Manajemen Unit')
@section('page_title', 'Manajemen Unit / Kamar')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
        <form method="GET" action="{{ route('units.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" style="width: 200px;" placeholder="Cari nama unit...">
            <select name="tipe" class="form-select form-select-sm" style="width: auto;">
                <option value="">Semua Tipe</option>
                <option value="kamar" @selected(($tipe ?? '') === 'kamar')>Kamar</option>
                <option value="rumah" @selected(($tipe ?? '') === 'rumah')>Rumah</option>
            </select>
            <select name="status" class="form-select form-select-sm" style="width: auto;">
                <option value="">Semua Status</option>
                <option value="kosong" @selected(($status ?? '') === 'kosong')>Kosong</option>
                <option value="terisi" @selected(($status ?? '') === 'terisi')>Terisi</option>
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
            @if ($search || ($tipe ?? '') || ($status ?? ''))
                <a href="{{ route('units.index') }}" class="btn btn-light border btn-sm text-muted">Reset</a>
            @endif
        </form>
        <button type="button" class="btn btn-success btn-sm fw-semibold align-self-start align-self-lg-auto text-nowrap flex-shrink-0" data-bs-toggle="modal" data-bs-target="#createUnitModal">
            <i class="bi bi-plus-circle me-1"></i>Tambah Unit
        </button>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nama Unit</th>
                        <th>Tipe</th>
                        <th>Nominal Iuran</th>
                        <th>Kapasitas / Luas</th>
                        <th>Status</th>
                        <th>Penghuni</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $index => $unit)
                        @php
                            $cannotDelete = $unit->users_count > 0 || $unit->tiket_laporans_count > 0 || $unit->tagihan_iurans_count > 0;
                        @endphp
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($unit->foto_path)
                                        <img src="{{ asset('storage/' . $unit->foto_path) }}" alt="{{ $unit->nama_unit }}" class="rounded object-fit-cover flex-shrink-0" style="width: 40px; height: 40px;">
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $unit->nama_unit }}</div>
                                        @if (count($unit->fasilitasList()) > 0)
                                            <div class="small text-muted">{{ implode(', ', array_slice($unit->fasilitasList(), 0, 3)) }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-secondary text-uppercase">{{ $unit->tipe }}</span></td>
                            <td class="tabular-nums text-nowrap">Rp {{ number_format($unit->nominal_iuran, 0, ',', '.') }}</td>
                            <td class="small text-muted text-nowrap">
                                {{ $unit->kapasitas ?? 1 }} org
                                @if ($unit->luas_m2)
                                    &middot; {{ $unit->luas_m2 }} m&sup2;
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $unit->status === 'terisi' ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">
                                    {{ $unit->status }}
                                </span>
                            </td>
                            <td class="text-nowrap">{{ $unit->users_count }} orang</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('units.show', $unit) }}" class="btn btn-outline-secondary btn-sm" title="Detail Unit" aria-label="Detail Unit {{ $unit->nama_unit }}">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editUnitModal{{ $unit->id }}" title="Edit Unit" aria-label="Edit Unit {{ $unit->nama_unit }}">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                @if ($cannotDelete)
                                    <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Tidak dapat dihapus karena masih memiliki data penghuni, laporan, atau tagihan" aria-label="Hapus Unit dinonaktifkan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @else
                                    <form action="{{ route('units.destroy', $unit) }}" method="POST" class="d-inline delete-unit-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-delete-unit" data-name="{{ $unit->nama_unit }}" title="Hapus Unit" aria-label="Hapus Unit {{ $unit->nama_unit }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada data unit yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Modals (placed OUTSIDE table so HTML parser keeps <form> intact) -->
@foreach ($units as $unit)
    <div class="modal fade" id="editUnitModal{{ $unit->id }}" tabindex="-1" aria-labelledby="editUnitLabel{{ $unit->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ route('units.update', $unit) }}" enctype="multipart/form-data" class="modal-content bg-white shadow">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="editUnitLabel{{ $unit->id }}">Edit Unit: {{ $unit->nama_unit }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Unit <span class="text-danger">*</span></label>
                        <input type="text" name="nama_unit" class="form-control" value="{{ $unit->nama_unit }}" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tipe <span class="text-danger">*</span></label>
                            <select name="tipe" class="form-select" required>
                                <option value="kamar" @selected($unit->tipe === 'kamar')>Kamar</option>
                                <option value="rumah" @selected($unit->tipe === 'rumah')>Rumah</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="kosong" @selected($unit->status === 'kosong') @disabled($unit->users_count > 0)>Kosong</option>
                                <option value="terisi" @selected($unit->status === 'terisi')>Terisi</option>
                            </select>
                            @if ($unit->users_count > 0)
                                <div class="form-text text-muted small">Masih dihuni ({{ $unit->users_count }} orang).</div>
                            @endif
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Iuran (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="nominal_iuran" class="form-control" value="{{ $unit->nominal_iuran }}" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Luas (m&sup2;)</label>
                            <input type="number" name="luas_m2" class="form-control" value="{{ $unit->luas_m2 }}" min="1" placeholder="12">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kapasitas</label>
                            <input type="number" name="kapasitas" class="form-control" value="{{ $unit->kapasitas ?? 1 }}" min="1" max="20">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fasilitas (pisahkan dengan koma)</label>
                        <input type="text" name="fasilitas" class="form-control" value="{{ $unit->fasilitas }}" placeholder="AC, Wi-Fi, Kamar Mandi Dalam, Kasur">
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Foto Unit (Opsional)</label>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text small">Maks. 2 MB (JPG/PNG/WEBP).</div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<!-- Create Modal -->
<div class="modal fade" id="createUnitModal" tabindex="-1" aria-labelledby="createUnitLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="{{ route('units.store') }}" enctype="multipart/form-data" class="modal-content bg-white shadow">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="createUnitLabel">Tambah Unit Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Unit <span class="text-danger">*</span></label>
                    <input type="text" name="nama_unit" class="form-control" placeholder="Contoh: Kamar A-03" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tipe <span class="text-danger">*</span></label>
                        <select name="tipe" class="form-select" required>
                            <option value="kamar">Kamar</option>
                            <option value="rumah">Rumah</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="kosong">Kosong</option>
                            <option value="terisi">Terisi</option>
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Iuran (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="nominal_iuran" class="form-control" placeholder="850000" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Luas (m&sup2;)</label>
                        <input type="number" name="luas_m2" class="form-control" min="1" placeholder="12">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Kapasitas</label>
                        <input type="number" name="kapasitas" class="form-control" value="1" min="1" max="20">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Fasilitas (pisahkan dengan koma)</label>
                    <input type="text" name="fasilitas" class="form-control" placeholder="AC, Wi-Fi, Kamar Mandi Dalam, Kasur">
                </div>
                <div class="mb-1">
                    <label class="form-label fw-semibold">Foto Unit (Opsional)</label>
                    <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <div class="form-text small">Maks. 2 MB (JPG/PNG/WEBP).</div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success fw-semibold">Tambah Unit</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.btn-delete-unit').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = this.closest('.delete-unit-form');
            const name = this.dataset.name;
            Swal.fire({
                title: `Hapus ${name}?`,
                text: 'Data unit yang dihapus tidak dapat dikembalikan.',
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
