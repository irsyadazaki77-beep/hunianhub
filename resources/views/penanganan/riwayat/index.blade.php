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
            <a id="btnExportPdf"
               href="{{ route('penanganan.riwayat.export-pdf') }}"
               data-base-url="{{ route('penanganan.riwayat.export-pdf') }}"
               class="btn btn-outline-danger">
                <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </a>
            <a id="btnExportExcel"
               href="{{ route('penanganan.riwayat.export-excel') }}"
               data-base-url="{{ route('penanganan.riwayat.export-excel') }}"
               class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
            </a>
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
            <table id="tabelRiwayat" data-ajax-url="{{ route('penanganan.riwayat.data') }}" class="table table-striped table-hover align-middle w-100">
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
