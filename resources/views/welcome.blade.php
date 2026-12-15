@extends('layouts.app')

@section('title', 'Portal Hunian')

@section('content')
<section class="portal-hero text-white py-5">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="d-inline-flex align-items-center gap-2 border border-secondary rounded-pill px-3 py-1 small text-light mb-3">
                    <span class="bg-success rounded-circle d-inline-block" style="width: 8px; height: 8px;"></span>
                    <span>SDG 11 &middot; Sistem Layanan Penghuni &amp; Permukiman</span>
                </div>
                <h1 class="display-6 fw-bold mb-3">Portal Transparansi Fasilitas &amp; Administrasi Hunian</h1>
                <p class="text-white-50 mb-4" style="max-width: 560px;">
                    Akses satu pintu untuk penghuni dan pengelola: pantau status perbaikan fasilitas, cek ketersediaan unit, dan kelola iuran bulanan secara terstruktur.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary fw-semibold px-4 py-2">
                            <i class="bi bi-speedometer2 me-2"></i>Masuk ke Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary fw-semibold px-4 py-2">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Akun
                        </a>
                        <a href="#unit-tersedia" class="btn btn-outline-light px-4 py-2">
                            Lihat Unit Tersedia
                        </a>
                    @endauth
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card bg-dark border border-secondary text-white rounded-4 shadow-lg">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="small fw-semibold text-uppercase text-white-50">Statistik Lingkungan Saat Ini</span>
                            <span class="badge bg-primary">Live</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold tabular-nums">{{ $stats['units'] }}</div>
                                    <div class="small text-white-50">Total Unit</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold text-info tabular-nums">{{ $stats['units_kosong'] }}</div>
                                    <div class="small text-white-50">Unit Kosong</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold text-warning tabular-nums">{{ $stats['tiket_aktif'] }}</div>
                                    <div class="small text-white-50">Laporan Aktif</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold text-success tabular-nums">{{ $stats['tiket_selesai'] }}</div>
                                    <div class="small text-white-50">Laporan Tuntas</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="unit-tersedia" class="py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Kolom Kiri: Unit Tersedia -->
            <div class="col-lg-7">
                <div class="mb-3">
                    <h4 class="fw-bold mb-1">Unit / Kamar Tersedia</h4>
                    <p class="text-muted small mb-0">Pilih unit kosong untuk langsung mendaftar sebagai penghuni.</p>
                </div>

                <div class="row g-3">
                    @forelse ($availableUnits as $unit)
                        <div class="col-md-6">
                            <div class="card card-subtle bg-white rounded-3 h-100 shadow-sm">
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-primary-subtle text-primary text-uppercase">{{ $unit->tipe }}</span>
                                            <span class="badge bg-success-subtle text-success">Tersedia</span>
                                        </div>
                                        <h6 class="fw-bold mb-1">{{ $unit->nama_unit }}</h6>
                                        <div class="text-dark fw-semibold small mb-3">
                                            Rp {{ number_format($unit->nominal_iuran, 0, ',', '.') }} <span class="text-muted fw-normal">/ bulan</span>
                                        </div>
                                    </div>
                                    @guest
                                        <a href="{{ route('register', ['unit_id' => $unit->id]) }}" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                                            Daftar di Unit Ini
                                        </a>
                                    @endguest
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="card border bg-white rounded-3 p-4 text-center text-muted">
                                <i class="bi bi-building-check fs-2 mb-2"></i>
                                <div class="small">Saat ini seluruh unit sudah terisi.</div>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Kolom Kanan: Ringkasan Layanan (Agregat Publik, Tanpa Data Sensitif Kamar) -->
            <div class="col-lg-5">
                <div class="mb-3">
                    <h4 class="fw-bold mb-1">Ringkasan Penanganan Fasilitas</h4>
                    <p class="text-muted small mb-0">Rekap agregat laporan fasilitas yang masuk dan diselesaikan pengelola.</p>
                </div>

                <div class="saas-card p-4">
                    @php
                        $totalLaporan = max($stats['tiket_total'], 1);
                        $pctTuntas = round(($stats['tiket_selesai'] / $totalLaporan) * 100);
                    @endphp
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold">Tingkat Penyelesaian Laporan</span>
                        <span class="fw-bold text-primary tabular-nums">{{ $pctTuntas }}%</span>
                    </div>
                    <div class="progress mb-4" style="height: 8px; border-radius: 999px;">
                        <div class="progress-bar bg-primary" style="width: {{ $pctTuntas }}%"></div>
                    </div>

                    <div class="small fw-semibold text-muted text-uppercase mb-2">Sebaran Kategori Kendala</div>
                    <div class="list-group list-group-flush">
                        @foreach (['air' => 'Air & Sanitasi', 'listrik' => 'Listrik', 'wifi' => 'Wi-Fi & Jaringan', 'kebersihan' => 'Kebersihan', 'lainnya' => 'Lainnya'] as $key => $label)
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center small">
                                <span>{{ $label }}</span>
                                <span class="badge bg-light text-dark border tabular-nums">{{ (int) ($kategoriStats[$key] ?? 0) }} laporan</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
