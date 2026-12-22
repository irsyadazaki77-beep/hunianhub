@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Pengelola')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 h-100">
            <div class="text-muted small mb-1">Total Unit</div>
            <div class="d-flex align-items-baseline justify-content-between">
                <span class="fs-3 fw-bold tabular-nums">{{ $stats['units'] }}</span>
                <span class="status-pill status-pill-success">
                    <span class="dot"></span>{{ $stats['units_terisi'] }} terisi
                </span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 h-100">
            <div class="text-muted small mb-1">Tiket Laporan</div>
            <div class="d-flex align-items-baseline justify-content-between">
                <span class="fs-3 fw-bold tabular-nums">{{ $stats['tiket'] }}</span>
                <span class="status-pill status-pill-info">
                    <span class="dot"></span>{{ $stats['tiket_aktif'] }} aktif
                </span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 h-100">
            <div class="text-muted small mb-1">Tiket Selesai</div>
            <div class="d-flex align-items-baseline justify-content-between">
                <span class="fs-3 fw-bold tabular-nums">{{ $stats['tiket_selesai'] }}</span>
                <span class="status-pill status-pill-success">
                    <span class="dot"></span>Tuntas
                </span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 h-100">
            <div class="text-muted small mb-1">Tagihan Perlu Verifikasi</div>
            <div class="d-flex align-items-baseline justify-content-between">
                <span class="fs-3 fw-bold tabular-nums">{{ $stats['iuran_menunggu'] }}</span>
                <span class="status-pill status-pill-warning">
                    <span class="dot"></span>{{ $stats['iuran_lunas'] }} lunas
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="saas-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Laporan per Kategori</h6>
                <span class="text-muted small">Seluruh Unit Hunian</span>
            </div>
            <div style="height: 240px;">
                <canvas id="kategoriChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="saas-card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h6 class="fw-bold mb-3">Status Penanganan</h6>
                @php
                    $totalT = max($stats['tiket'], 1);
                    $pctSelesai = round(($stats['tiket_selesai'] / $totalT) * 100);
                    $pctProses = round(($stats['tiket_proses'] / $totalT) * 100);
                    $pctPending = max(0, 100 - $pctSelesai - $pctProses);
                @endphp
                <div class="progress mb-4" style="height: 10px; border-radius: 999px;">
                    <div class="progress-bar bg-primary" style="width: {{ $pctSelesai }}%"></div>
                    <div class="progress-bar bg-info" style="width: {{ $pctProses }}%"></div>
                    <div class="progress-bar bg-warning" style="width: {{ $pctPending }}%"></div>
                </div>

                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="d-flex align-items-center gap-2"><span class="rounded-circle bg-primary d-inline-block" style="width:8px;height:8px;"></span>Selesai</span>
                        <span class="fw-semibold tabular-nums">{{ $stats['tiket_selesai'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="d-flex align-items-center gap-2"><span class="rounded-circle bg-info d-inline-block" style="width:8px;height:8px;"></span>Diproses</span>
                        <span class="fw-semibold tabular-nums">{{ $stats['tiket_proses'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="d-flex align-items-center gap-2"><span class="rounded-circle bg-warning d-inline-block" style="width:8px;height:8px;"></span>Pending</span>
                        <span class="fw-semibold tabular-nums">{{ $stats['tiket_pending'] }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-top mt-3 d-grid gap-2">
                <a href="{{ route('admin.penghuni.index', ['status_lapor_rt' => 'menunggu_verifikasi']) }}" class="btn btn-light border btn-sm fw-medium d-flex justify-content-between align-items-center">
                    <span>Verifikasi RT/RW</span>
                    <span class="badge {{ ($stats['penghuni_menunggu'] ?? 0) > 0 ? 'bg-warning text-dark' : 'bg-secondary' }} rounded-pill">{{ $stats['penghuni_menunggu'] ?? 0 }}</span>
                </a>
                <a href="{{ route('penanganan.dashboard') }}" class="btn btn-light border btn-sm fw-medium">
                    Kelola Tracking &amp; Penanganan
                </a>
                <a href="{{ route('tagihan.index') }}" class="btn btn-light border btn-sm fw-medium">
                    Kelola Tagihan Iuran
                </a>
            </div>
        </div>
    </div>
</div>

<div class="saas-card overflow-hidden">
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Laporan Terbaru Masuk</h6>
        <a href="{{ route('penanganan.dashboard') }}" class="text-primary small fw-semibold text-decoration-none">Proses Semua &rarr;</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-muted text-uppercase">
                <tr>
                    <th class="ps-4">Unit</th>
                    <th>Pelapor</th>
                    <th>Judul Kendala</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentTikets as $tiket)
                    <tr>
                        <td class="ps-4 fw-semibold text-nowrap">{{ $tiket->unit->nama_unit ?? '-' }}</td>
                        <td class="text-muted small text-nowrap">{{ $tiket->user->name ?? '-' }}</td>
                        <td>{{ $tiket->judul }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ $tiket->kategori }}</span></td>
                        <td class="text-nowrap">
                            @php
                                $pillClass = match($tiket->status) {
                                    'pending' => 'status-pill-warning',
                                    'proses' => 'status-pill-info',
                                    'selesai' => 'status-pill-success',
                                    default => 'status-pill-info',
                                };
                            @endphp
                            <span class="status-pill {{ $pillClass }}">
                                <span class="dot"></span>{{ ucfirst($tiket->status) }}
                            </span>
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            <a href="{{ route('penanganan.tiket.show', $tiket) }}" class="btn btn-light border btn-sm">Proses</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada tiket laporan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('kategoriChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'Jumlah Laporan',
                    data: @json($chartValues),
                    backgroundColor: 'rgba(47, 94, 78, 0.88)',
                    borderRadius: 8,
                    barThickness: 36
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
</script>
@endpush
