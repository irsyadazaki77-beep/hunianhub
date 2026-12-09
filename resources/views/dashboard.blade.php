@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Ringkasan')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1">Halo, {{ Auth::user()->name }}!</h4>
    <p class="text-muted small mb-0">
        @if (Auth::user()->unit)
            Unit Anda: <strong>{{ Auth::user()->unit->nama_unit }}</strong> &middot;
        @endif
        Ringkasan kondisi fasilitas dan iuran hunian saat ini.
    </p>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm card-hover h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Total Unit</div>
                    <div class="fs-2 fw-bold text-success">{{ $stats['units'] }}</div>
                </div>
                <div class="bg-success-subtle text-success rounded-3 p-3">
                    <i class="bi bi-building fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm card-hover h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Unit Terisi</div>
                    <div class="fs-2 fw-bold text-info">{{ $stats['units_terisi'] }}</div>
                </div>
                <div class="bg-info-subtle text-info rounded-3 p-3">
                    <i class="bi bi-people-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm card-hover h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Tiket Laporan</div>
                    <div class="fs-2 fw-bold text-warning">{{ $stats['tiket'] }}</div>
                </div>
                <div class="bg-warning-subtle text-warning rounded-3 p-3">
                    <i class="bi bi-wrench-adjustable fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm card-hover h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small">Iuran Lunas</div>
                    <div class="fs-2 fw-bold text-primary">{{ $stats['iuran_lunas'] }}</div>
                </div>
                <div class="bg-primary-subtle text-primary rounded-3 p-3">
                    <i class="bi bi-cash-coin fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold border-0 pt-3">
                <i class="bi bi-pie-chart-fill text-success me-2"></i>Laporan per Kategori
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="kategoriChart" style="max-height: 260px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold border-0 pt-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history text-success me-2"></i>Tiket Laporan Terbaru</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Unit</th>
                                <th>Judul Kendala</th>
                                <th>Kategori</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentTikets as $tiket)
                                <tr>
                                    <td class="fw-semibold">{{ $tiket->unit->nama_unit ?? '-' }}</td>
                                    <td>{{ $tiket->judul }}</td>
                                    <td><span class="badge bg-secondary text-uppercase">{{ $tiket->kategori }}</span></td>
                                    <td>
                                        @php
                                            $badge = match($tiket->status) {
                                                'pending' => 'bg-warning text-dark',
                                                'proses' => 'bg-info text-dark',
                                                'selesai' => 'bg-success',
                                                default => 'bg-secondary',
                                            };
                                        @endphp
                                        <span class="badge {{ $badge }} text-uppercase">{{ $tiket->status }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada tiket laporan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('kategoriChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    data: @json($chartValues),
                    backgroundColor: ['#198754', '#ffc107', '#0dcaf0', '#6c757d', '#dc3545'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
</script>
@endpush
