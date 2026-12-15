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
                    Akses satu pintu untuk penghuni dan pengelola: pantau status perbaikan fasilitas, cek ketersediaan unit, dan kelola iuran bulanan tanpa tenggelam di grup chat.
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
                            <span class="small fw-semibold text-uppercase text-white-50">Status Lingkungan Saat Ini</span>
                            <span class="badge bg-primary">Live</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold">{{ $stats['units'] }}</div>
                                    <div class="small text-white-50">Total Unit</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold text-info">{{ $stats['units_kosong'] }}</div>
                                    <div class="small text-white-50">Unit Kosong</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold text-warning">{{ $stats['tiket_aktif'] }}</div>
                                    <div class="small text-white-50">Kendala Diproses</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold text-success">{{ $stats['penghuni'] }}</div>
                                    <div class="small text-white-50">Penghuni Aktif</div>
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
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div>
                        <h4 class="fw-bold mb-1">Unit / Kamar Tersedia</h4>
                        <p class="text-muted small mb-0">Pilih unit kosong untuk langsung mendaftar sebagai penghuni.</p>
                    </div>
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

            <!-- Kolom Kanan: Papan Transparansi Fasilitas -->
            <div class="col-lg-5">
                <div class="mb-3">
                    <h4 class="fw-bold mb-1">Papan Status Fasilitas</h4>
                    <p class="text-muted small mb-0">Transparansi tindak lanjut laporan kendala di lingkungan hunian.</p>
                </div>

                <div class="card border bg-white rounded-3 shadow-sm">
                    <div class="list-group list-group-flush rounded-3">
                        @forelse ($recentPublicTikets as $tiket)
                            <div class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <span class="fw-semibold small">{{ $tiket->judul }}</span>
                                    @php
                                        $badge = match($tiket->status) {
                                            'pending' => 'bg-warning text-dark',
                                            'proses' => 'bg-info text-dark',
                                            'selesai' => 'bg-success',
                                            default => 'bg-secondary',
                                        };
                                    @endphp
                                    <span class="badge {{ $badge }} text-uppercase">{{ $tiket->status }}</span>
                                </div>
                                <div class="text-muted small d-flex justify-content-between">
                                    <span><i class="bi bi-geo-alt me-1"></i>{{ $tiket->unit->nama_unit ?? 'Umum' }} &middot; {{ ucfirst($tiket->kategori) }}</span>
                                    <span>{{ $tiket->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="list-group-item p-4 text-center text-muted small">
                                Belum ada laporan fasilitas yang tercatat.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
