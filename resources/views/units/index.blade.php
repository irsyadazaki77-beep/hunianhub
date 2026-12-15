@extends('layouts.dashboard')

@section('title', 'Manajemen Unit')
@section('page_title', 'Manajemen Unit / Kamar')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <form method="GET" action="{{ route('units.index') }}" class="d-flex gap-2">
            <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari nama unit...">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Cari</button>
        </form>
        <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createUnitModal">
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
                        <th>Status</th>
                        <th>Penghuni</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $index => $unit)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="fw-semibold">{{ $unit->nama_unit }}</td>
                            <td><span class="badge bg-secondary text-uppercase">{{ $unit->tipe }}</span></td>
                            <td>Rp {{ number_format($unit->nominal_iuran, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $unit->status === 'terisi' ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">
                                    {{ $unit->status }}
                                </span>
                            </td>
                            <td>{{ $unit->users_count }} orang</td>
                            <td class="text-end">
                                <a href="{{ route('units.show', $unit) }}" class="btn btn-outline-info btn-sm" title="Detail Unit">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editUnitModal{{ $unit->id }}" title="Edit Unit">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <form action="{{ route('units.destroy', $unit) }}" method="POST" class="d-inline delete-unit-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-outline-danger btn-sm btn-delete-unit" data-name="{{ $unit->nama_unit }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editUnitModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <form method="POST" action="{{ route('units.update', $unit) }}" class="modal-content">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Edit Unit: {{ $unit->nama_unit }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Nama Unit</label>
                                            <input type="text" name="nama_unit" class="form-control" value="{{ $unit->nama_unit }}" required>
                                        </div>
                                        <div class="row g-3 mb-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Tipe</label>
                                                <select name="tipe" class="form-select" required>
                                                    <option value="kamar" @selected($unit->tipe === 'kamar')>Kamar</option>
                                                    <option value="rumah" @selected($unit->tipe === 'rumah')>Rumah</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Status</label>
                                                <select name="status" class="form-select" required>
                                                    <option value="kosong" @selected($unit->status === 'kosong')>Kosong</option>
                                                    <option value="terisi" @selected($unit->status === 'terisi')>Terisi</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Nominal Iuran (Rp)</label>
                                            <input type="number" name="nominal_iuran" class="form-control" value="{{ $unit->nominal_iuran }}" min="0" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-success fw-semibold">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada data unit.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('units.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Unit Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Unit</label>
                    <input type="text" name="nama_unit" class="form-control" placeholder="Contoh: Kamar A-03" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tipe</label>
                        <select name="tipe" class="form-select" required>
                            <option value="kamar">Kamar</option>
                            <option value="rumah">Rumah</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="kosong">Kosong</option>
                            <option value="terisi">Terisi</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nominal Iuran (Rp)</label>
                    <input type="number" name="nominal_iuran" class="form-control" placeholder="850000" min="0" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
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
