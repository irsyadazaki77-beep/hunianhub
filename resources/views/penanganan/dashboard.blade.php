@extends('penanganan.layouts.app')

@section('title', 'Dashboard Tracking & Penanganan')
@section('page_title', 'Tracking Laporan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold mb-1">
            <i class="bi bi-speedometer2 text-primary me-2"></i>Dashboard Tracking &amp; Penanganan
        </h3>
        <p class="text-muted mb-0">Ringkasan status laporan kerusakan dan pemantauan progres penanganan hunian.</p>
    </div>

    @if (auth()->user()->role === 'admin')
        <a href="{{ route('penanganan.riwayat.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Catat Riwayat Penanganan
        </a>
    @endif
</div>

{{-- Kartu Ringkasan --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Tiket</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['total'] }}</div>
                <div class="small text-muted">Semua laporan</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
            <div class="card-body">
                <div class="text-muted small">Pending</div>
                <div class="fs-3 fw-bold text-warning">{{ $stats['pending'] }}</div>
                <div class="small text-muted">Menunggu proses</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body">
                <div class="text-muted small">Diproses</div>
                <div class="fs-3 fw-bold text-info">{{ $stats['proses'] }}</div>
                <div class="small text-muted">Sedang ditangani</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="text-muted small">Selesai</div>
                <div class="fs-3 fw-bold text-success">{{ $stats['selesai'] }}</div>
                <div class="small text-muted">Tuntas ditangani</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Bulan Ini</div>
                <div class="fs-3 fw-bold text-dark">{{ $stats['bulan_ini'] }}</div>
                <div class="small text-muted">{{ now()->translatedFormat('F Y') }}</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100 bg-primary text-white">
            <div class="card-body">
                <div class="small opacity-75">Rata-rata Selesai</div>
                <div class="fs-5 fw-bold mt-1">{{ $rataRataWaktu }}</div>
                <div class="small opacity-75 mt-1">Waktu penyelesaian</div>
            </div>
        </div>
    </div>
</div>

{{-- Grafik Analitik & Ringkasan Hunian --}}
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-bar-chart-fill text-primary me-2"></i>Tiket per Kategori
                </h6>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 220px;">
                    <canvas
                        data-chart="bar"
                        data-labels='@json($chartKategori["labels"])'
                        data-values='@json($chartKategori["values"])'
                        height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-pie-chart-fill text-primary me-2"></i>Status Penanganan
                </h6>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 220px;">
                    <canvas
                        data-chart="doughnut"
                        data-labels='@json($chartStatus["labels"])'
                        data-values='@json($chartStatus["values"])'
                        data-colors='@json(["#c2410c", "#475569", "#2f5e4e"])'
                        height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-house-heart-fill text-primary me-2"></i>Ringkasan Hunian
                </h6>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                @if (auth()->user()->role === 'admin')
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-door-closed text-success me-1"></i> Unit Terisi</span>
                            <span class="badge bg-success rounded-pill">{{ $ringkasanHunian['unit_terisi'] }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-door-open text-secondary me-1"></i> Unit Kosong</span>
                            <span class="badge bg-secondary rounded-pill">{{ $ringkasanHunian['unit_kosong'] }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-hourglass-split text-warning me-1"></i> Tagihan Verifikasi</span>
                            <span class="badge bg-warning text-dark rounded-pill">{{ $ringkasanHunian['tagihan_menunggu'] }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-exclamation-circle text-danger me-1"></i> Tagihan Belum Bayar</span>
                            <span class="badge bg-danger rounded-pill">{{ $ringkasanHunian['tagihan_belum'] }}</span>
                        </li>
                    </ul>
                @else
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-door-open text-primary me-1"></i> Unit Anda</span>
                            <span class="fw-semibold small">{{ $ringkasanHunian['unit']?->nama_unit ?? 'Belum ditentukan' }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-building text-secondary me-1"></i> Tipe Unit</span>
                            <span class="badge bg-light text-dark border text-capitalize">{{ $ringkasanHunian['unit']?->tipe ?? '-' }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-receipt text-danger me-1"></i> Tagihan Belum Lunas</span>
                            <span class="badge {{ $ringkasanHunian['tagihan_belum'] > 0 ? 'bg-danger' : 'bg-success' }} rounded-pill">
                                {{ $ringkasanHunian['tagihan_belum'] }}
                            </span>
                        </li>
                    </ul>
                @endif

                @if (Route::has('tagihan.index'))
                    <div class="mt-3">
                        <a href="{{ route('tagihan.index') }}" class="btn btn-outline-primary btn-sm w-100">
                            <i class="bi bi-receipt me-1"></i> Lihat Tagihan Iuran
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- 5 Tiket Terbaru --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>5 Tiket Terbaru</h6>
        <a href="{{ route('penanganan.riwayat.index') }}" class="btn btn-sm btn-outline-secondary">
            Lihat Semua Riwayat <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Judul Laporan</th>
                    <th>Unit</th>
                    <th>Pelapor</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Log</th>
                    <th>Waktu Lapor</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tiketTerbaru as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->judul }}</td>
                        <td class="text-nowrap">{{ $item->unit?->nama_unit ?? '-' }}</td>
                        <td class="text-nowrap">{{ $item->user?->name ?? '-' }}</td>
                        <td class="text-nowrap"><span class="badge bg-secondary-subtle text-secondary-emphasis text-uppercase">{{ $item->kategori }}</span></td>
                        <td class="text-nowrap">
                            @if ($item->status === 'pending')
                                <span class="status-pill status-pill-warning"><span class="dot"></span>Pending</span>
                            @elseif ($item->status === 'proses')
                                <span class="status-pill status-pill-info"><span class="dot"></span>Diproses</span>
                            @else
                                <span class="status-pill status-pill-success"><span class="dot"></span>Selesai</span>
                            @endif
                        </td>
                        <td class="text-nowrap"><span class="badge bg-light text-dark border">{{ $item->riwayat_penanganans_count }} log</span></td>
                        <td class="small text-muted text-nowrap">{{ $item->created_at?->format('d M Y H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('penanganan.tiket.show', $item) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada tiket laporan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- DataTables Daftar Semua Tiket + Filter --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-table text-primary me-2"></i>Daftar Tiket Laporan (DataTables)</h6>
    </div>
    <div class="card-body">
        <div class="row g-2 mb-3 align-items-end">
            <div class="col-6 col-md-4 col-xl-2">
                <label for="filterStatus" class="form-label small fw-semibold">Filter Status</label>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="proses">Diproses</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <label for="filterKategori" class="form-label small fw-semibold">Filter Kategori</label>
                <select id="filterKategori" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <option value="air">Air</option>
                    <option value="listrik">Listrik</option>
                    <option value="wifi">Wi-Fi</option>
                    <option value="kebersihan">Kebersihan</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </div>
            @if (auth()->user()->role === 'admin')
                <div class="col-6 col-md-4 col-xl-2">
                    <label for="filterUnit" class="form-label small fw-semibold">Filter Unit</label>
                    <select id="filterUnit" class="form-select form-select-sm">
                        <option value="">Semua Unit</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-6 col-md-4 col-xl-2">
                <label for="filterMulai" class="form-label small fw-semibold">Dari Tanggal</label>
                <input type="date" id="filterMulai" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <label for="filterSelesai" class="form-label small fw-semibold">Sampai Tanggal</label>
                <input type="date" id="filterSelesai" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-4 col-xl-2 d-flex gap-2">
                    <button type="button" id="btnResetFilter" class="btn btn-outline-secondary btn-sm w-100">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                    </button>
            </div>
        </div>

        <div class="table-responsive">
            <table id="tabelTiket" class="table table-striped table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Judul</th>
                        <th>Pelapor</th>
                        <th>Unit</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Tanggal Lapor</th>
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
        const table = $('#tabelTiket').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: @json(route('penanganan.tiket.data')),
                data: function (d) {
                    d.status = $('#filterStatus').val();
                    d.kategori = $('#filterKategori').val();
                    d.unit_id = $('#filterUnit').val();
                    d.tanggal_mulai = $('#filterMulai').val();
                    d.tanggal_selesai = $('#filterSelesai').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
                { data: 'judul', name: 'judul' },
                { data: 'pelapor', name: 'user.name', orderable: false },
                { data: 'unit_nama', name: 'unit.nama_unit', orderable: false },
                { data: 'kategori', name: 'kategori' },
                { data: 'status', name: 'status' },
                { data: 'created_at', name: 'created_at' },
                { data: 'aksi', name: 'aksi', orderable: false, searchable: false }
            ],
            order: [[6, 'desc']],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ tiket',
                infoEmpty: 'Tidak ada data tiket',
                zeroRecords: 'Data tidak ditemukan',
                processing: 'Memuat data...'
            }
        });

        $('#filterStatus, #filterKategori, #filterUnit, #filterMulai, #filterSelesai').on('change', function () {
            table.ajax.reload();
        });

        $('#btnResetFilter').on('click', function () {
            $('#filterStatus, #filterKategori, #filterUnit, #filterMulai, #filterSelesai').val('');
            table.ajax.reload();
        });
    });
</script>
@endpush
