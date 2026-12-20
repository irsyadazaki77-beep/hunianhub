@extends('penanganan.layouts.app')

@section('title', 'Riwayat Penanganan')
@section('page_title', 'Riwayat Penanganan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">
            <i class="bi bi-clipboard2-check text-primary me-2"></i>Riwayat Penanganan Tiket
        </h3>
        <p class="text-muted mb-0">Log kronologis penanganan kerusakan dan pemeliharaan unit hunian.</p>
    </div>

    @if (auth()->user()->role === 'admin')
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-success" disabled title="Segera hadir">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </button>
            <a href="{{ route('penanganan.riwayat.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Tambah Riwayat
            </a>
        </div>
    @endif
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-md-3">
                <label for="filterStatus" class="form-label small fw-semibold">Filter Status</label>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="proses">Diproses</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
            @if (auth()->user()->role === 'admin')
                <div class="col-md-3">
                    <label for="filterUnit" class="form-label small fw-semibold">Filter Unit</label>
                    <select id="filterUnit" class="form-select form-select-sm">
                        <option value="">Semua Unit</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-2">
                <label for="filterMulai" class="form-label small fw-semibold">Dari Tanggal</label>
                <input type="date" id="filterMulai" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label for="filterSelesai" class="form-label small fw-semibold">Sampai Tanggal</label>
                <input type="date" id="filterSelesai" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <button type="button" id="btnResetFilter" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table id="tabelRiwayat" class="table table-striped table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Tiket Laporan</th>
                        <th>Unit</th>
                        <th>Status Update</th>
                        <th>Catatan</th>
                        <th>Admin</th>
                        <th>Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        const table = $('#tabelRiwayat').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: @json(route('penanganan.riwayat.data')),
                data: function (d) {
                    d.status_update = $('#filterStatus').val();
                    d.unit_id = $('#filterUnit').val();
                    d.tanggal_mulai = $('#filterMulai').val();
                    d.tanggal_selesai = $('#filterSelesai').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'tiket_judul', name: 'tiketLaporan.judul', orderable: false },
                { data: 'unit_nama', name: 'tiketLaporan.unit.nama_unit', orderable: false },
                { data: 'status_update', name: 'status_update' },
                { data: 'catatan', name: 'catatan' },
                { data: 'admin_nama', name: 'admin.name', orderable: false },
                { data: 'created_at', name: 'created_at' },
                { data: 'aksi', name: 'aksi', orderable: false, searchable: false }
            ],
            order: [[6, 'desc']],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ riwayat',
                infoEmpty: 'Tidak ada data riwayat',
                zeroRecords: 'Data tidak ditemukan',
                processing: 'Memuat data...'
            }
        });

        $('#filterStatus, #filterUnit, #filterMulai, #filterSelesai').on('change', function () {
            table.ajax.reload();
        });

        $('#btnResetFilter').on('click', function () {
            $('#filterStatus, #filterUnit, #filterMulai, #filterSelesai').val('');
            table.ajax.reload();
        });
    });
</script>
@endpush
