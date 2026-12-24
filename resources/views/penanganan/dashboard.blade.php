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
        <div class="card border-0 shadow-sm h-100 kpi-filter-card" data-kpi-filter="" role="button" tabindex="0" title="Klik untuk menampilkan semua tiket">
            <div class="card-body">
                <div class="text-muted small">Total Tiket</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['total'] }}</div>
                <div class="small text-muted">Semua laporan</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100 accent-border-warning kpi-filter-card" data-kpi-filter="pending" role="button" tabindex="0" title="Klik untuk memfilter tiket Pending">
            <div class="card-body">
                <div class="text-muted small">Pending</div>
                <div class="fs-3 fw-bold text-status-warning">{{ $stats['pending'] }}</div>
                <div class="small text-muted">Menunggu proses</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100 accent-border-info kpi-filter-card" data-kpi-filter="proses" role="button" tabindex="0" title="Klik untuk memfilter tiket Diproses">
            <div class="card-body">
                <div class="text-muted small">Diproses</div>
                <div class="fs-3 fw-bold text-status-info">{{ $stats['proses'] }}</div>
                <div class="small text-muted">Sedang ditangani</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm h-100 accent-border-success kpi-filter-card" data-kpi-filter="selesai" role="button" tabindex="0" title="Klik untuk memfilter tiket Selesai">
            <div class="card-body">
                <div class="text-muted small">Selesai</div>
                <div class="fs-3 fw-bold text-status-success">{{ $stats['selesai'] }}</div>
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

{{-- Ringkasan SLA & Persentase Penyelesaian --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-md-7">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small fw-semibold text-dark">
                        <i class="bi bi-check2-all text-primary me-1"></i>Tingkat Penyelesaian Tiket
                    </span>
                    <span class="small fw-bold text-primary tabular-nums">{{ $stats['persentase_selesai'] }}% ({{ $stats['selesai'] }}/{{ $stats['total'] }})</span>
                </div>
                <div class="progress" style="height: 8px; background-color: #e5e2dc;">
                    <div class="progress-bar bg-primary" role="progressbar"
                         style="width: {{ $stats['persentase_selesai'] }}%;"
                         aria-valuenow="{{ $stats['persentase_selesai'] }}"
                         aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
            <div class="col-md-5 text-md-end">
                @if ($stats['terlambat'] > 0)
                    <span class="status-pill status-pill-danger">
                        <span class="dot"></span>
                        {{ $stats['terlambat'] }} Tiket Terlambat (&gt; 3 hari)
                    </span>
                @else
                    <span class="status-pill status-pill-success">
                        <span class="dot"></span>
                        SLA Aman — Tidak Ada Tiket Terlambat
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Sub-Menu Navigasi Dashboard Tracking --}}
<div class="mb-4">
    <ul class="nav penanganan-tabs" id="penangananDashboardTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="btn-tab-ringkasan" data-bs-toggle="tab" data-bs-target="#tab-ringkasan" type="button" role="tab" aria-controls="tab-ringkasan" aria-selected="true">
                <i class="bi bi-pie-chart me-1"></i> Ringkasan &amp; Grafik
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="btn-tab-terbaru" data-bs-toggle="tab" data-bs-target="#tab-terbaru" type="button" role="tab" aria-controls="tab-terbaru" aria-selected="false">
                <i class="bi bi-clock-history me-1"></i> Tiket Terbaru
                <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">{{ $tiketTerbaru->count() }}</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="btn-tab-semua-tiket" data-bs-toggle="tab" data-bs-target="#tab-semua-tiket" type="button" role="tab" aria-controls="tab-semua-tiket" aria-selected="false">
                <i class="bi bi-table me-1"></i> Semua Tiket
                <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">{{ $stats['total'] }}</span>
            </button>
        </li>
    </ul>
</div>

<div class="tab-content" id="penangananDashboardTabContent">
    {{-- Tab 1: Ringkasan & Grafik --}}
    <div class="tab-pane fade show active" id="tab-ringkasan" role="tabpanel" aria-labelledby="btn-tab-ringkasan" tabindex="0">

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
                            <span class="status-pill status-pill-success">{{ $ringkasanHunian['unit_terisi'] }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-door-open text-secondary me-1"></i> Unit Kosong</span>
                            <span class="status-pill status-pill-info">{{ $ringkasanHunian['unit_kosong'] }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-hourglass-split text-status-warning me-1"></i> Tagihan Verifikasi</span>
                            <span class="status-pill status-pill-warning">{{ $ringkasanHunian['tagihan_menunggu'] }}</span>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span class="small text-muted"><i class="bi bi-exclamation-circle text-danger me-1"></i> Tagihan Belum Bayar</span>
                            <span class="status-pill status-pill-danger">{{ $ringkasanHunian['tagihan_belum'] }}</span>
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
                            <span class="status-pill {{ $ringkasanHunian['tagihan_belum'] > 0 ? 'status-pill-danger' : 'status-pill-success' }}">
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

{{-- Grafik Tren Tiket (Fetch JSON - Pengayaan Modul 15) --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-graph-up text-primary me-2"></i>Tren Tiket Masuk vs Selesai
        </h6>
        <select id="selectTrenDays" class="form-select form-select-sm" style="width: auto;">
            <option value="7">7 Hari Terakhir</option>
            <option value="14" selected>14 Hari Terakhir</option>
            <option value="30">30 Hari Terakhir</option>
        </select>
    </div>
    <div class="card-body">
        <div style="position: relative; height: 240px;">
            <canvas id="chartTrenTiket" data-url="{{ route('penanganan.chart-data') }}"></canvas>
        </div>
    </div>
</div>

    </div>

    {{-- Tab 2: 5 Tiket Terbaru --}}
    <div class="tab-pane fade" id="tab-terbaru" role="tabpanel" aria-labelledby="btn-tab-terbaru" tabindex="0">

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
                            @if ($item->status !== 'selesai' && $item->created_at?->lte(now()->subDays(3)))
                                <span class="status-pill status-pill-danger ms-1"><span class="dot"></span>Terlambat</span>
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

    </div>

    {{-- Tab 3: Semua Tiket (DataTables) --}}
    <div class="tab-pane fade" id="tab-semua-tiket" role="tabpanel" aria-labelledby="btn-tab-semua-tiket" tabindex="0">

{{-- DataTables Daftar Semua Tiket + Filter --}}
<div id="sectionDaftarTiket" class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-table text-primary me-2"></i>Daftar Tiket Laporan (DataTables)</h6>
        @if (auth()->user()->role === 'admin')
            <div class="d-flex flex-wrap gap-2">
                <a id="btnExportTiketPdf"
                   href="{{ route('penanganan.tiket.export-list-pdf') }}"
                   data-base-url="{{ route('penanganan.tiket.export-list-pdf') }}"
                   class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
                </a>
                <a id="btnExportTiketExcel"
                   href="{{ route('penanganan.tiket.export-excel') }}"
                   data-base-url="{{ route('penanganan.tiket.export-excel') }}"
                   class="btn btn-outline-success btn-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </a>
            </div>
        @endif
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
            <table id="tabelTiket" data-ajax-url="{{ route('penanganan.tiket.data') }}" class="table table-striped table-hover align-middle w-100">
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
    </div>
</div>
@endsection
