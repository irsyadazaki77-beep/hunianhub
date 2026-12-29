@extends('layouts.app')

@section('title', 'Portal Hunian')

@section('content')
<section class="portal-hero text-white py-5">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="d-inline-flex align-items-center gap-2 border border-secondary border-opacity-50 rounded-pill px-3 py-1 small text-light mb-3 bg-white bg-opacity-10">
                    <span class="bg-lime rounded-circle d-inline-block" style="width: 8px; height: 8px;"></span>
                    <span>SDG 11 &middot; Permendagri No. 74 Tahun 2022</span>
                </div>
                <h1 class="display-6 fw-bold mb-3">Portal Pendataan Penduduk Nonpermanen &amp; Layanan Hunian</h1>
                <p class="text-white-50 mb-4" style="max-width: 580px;">
                    Digitalisasi wajib lapor RT/RW 1x24 jam bagi penghuni kos dan kontrakan, terintegrasi dengan pelaporan kerusakan fasilitas serta administrasi tagihan iuran dalam satu platform.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-lime btn-pill fw-semibold px-4 py-2">
                            <i class="bi bi-speedometer2 me-2"></i>Masuk ke Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-lime btn-pill fw-semibold px-4 py-2">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Akun
                        </a>
                        <a href="{{ route('register') }}" class="btn btn-outline-light btn-pill px-4 py-2">
                            Lapor Diri Penghuni Baru
                        </a>
                    @endauth
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border border-secondary border-opacity-25 text-white rounded-4 shadow-lg" style="background-color: #19191b;">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="small fw-semibold text-uppercase text-white-50">Statistik Lingkungan Saat Ini</span>
                            <span class="badge bg-lime rounded-pill px-3">Live</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-3 rounded-4 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold tabular-nums">{{ $stats['units'] }}</div>
                                    <div class="small text-white-50">Total Unit</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-4 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold tabular-nums" style="color: #c4b5fd;">{{ $stats['units_kosong'] }}</div>
                                    <div class="small text-white-50">Unit Kosong</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-4" style="background-color: #b8f35b; color: #111111;">
                                    <div class="fs-3 fw-bold tabular-nums">{{ $stats['tercatat_rt'] }}</div>
                                    <div class="small fw-medium" style="color: #27272a;">Tercatat RT/RW</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 rounded-4 bg-white bg-opacity-10">
                                    <div class="fs-3 fw-bold tabular-nums" style="color: #fdba74;">{{ $stats['tiket_selesai'] }}</div>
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

<!-- Landasan & Tujuan Sistem -->
<section class="bg-white border-bottom py-5">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-4">
                <span class="badge bg-lime rounded-pill px-3 py-2 fw-semibold mb-2">Mengapa HunianHub Dibuat?</span>
                <h4 class="fw-bold mb-2">Tertib Administrasi Nonpermanen &amp; Hunian Layak</h4>
                <p class="text-muted small mb-0">
                    Mengacu pada <strong>Permendagri No. 74 Tahun 2022</strong> (aturan wajib lapor 1x24 jam bagi mahasiswa kos &amp; pendatang) serta mendukung <strong>SDG 11</strong> untuk permukiman yang aman dan responsif.
                </p>
            </div>
            <div class="col-lg-8">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="saas-card p-3 h-100">
                            <div class="bento-icon-box mb-3" style="background-color: #ece8ff; color: #4c1d95;"><i class="bi bi-person-vcard"></i></div>
                            <h6 class="fw-bold mb-1">Lapor Diri RT/RW 1x24 Jam</h6>
                            <p class="text-muted small mb-0">Menggantikan fotokopi KTP kertas dengan pendataan digital NIK, asal daerah, dan kontak darurat yang siap direkap ke RT/RW.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="saas-card p-3 h-100">
                            <div class="bento-icon-box mb-3" style="background-color: #eefad5; color: #111111;"><i class="bi bi-wrench-adjustable"></i></div>
                            <h6 class="fw-bold mb-1">Pelaporan &amp; Tracking Fasilitas</h6>
                            <p class="text-muted small mb-0">Laporan kerusakan air, listrik, atau Wi-Fi tercatat rapi beserta foto bukti dan riwayat penanganannya.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="saas-card p-3 h-100">
                            <div class="bento-icon-box mb-3" style="background-color: #e3fcef; color: #14532d;"><i class="bi bi-receipt"></i></div>
                            <h6 class="fw-bold mb-1">Iuran &amp; Kuitansi PDF</h6>
                            <p class="text-muted small mb-0">Penghuni dapat mengunggah bukti transfer iuran dan mengunduh kuitansi PDF resmi setelah diverifikasi pengelola.</p>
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
                    <p class="text-muted small mb-0">Pilih unit kosong untuk mendaftar sekaligus melapor diri sebagai penghuni nonpermanen.</p>
                </div>

                <div class="row g-3">
                    @forelse ($availableUnits as $unit)
                        <div class="{{ $availableUnits->count() === 1 ? 'col-12' : 'col-md-6' }}">
                            <div class="card card-subtle bg-white rounded-3 h-100 shadow-sm overflow-hidden">
                                @if ($unit->foto_path)
                                    <img src="{{ asset('storage/' . $unit->foto_path) }}" alt="{{ $unit->nama_unit }}" class="w-100 object-fit-cover" style="height: 150px;">
                                @endif
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-primary-subtle text-primary text-uppercase">{{ $unit->tipe }}</span>
                                            <span class="badge bg-success-subtle text-success">Tersedia</span>
                                        </div>
                                        <h6 class="fw-bold mb-1">{{ $unit->nama_unit }}</h6>
                                        <div class="text-dark fw-semibold small mb-2">
                                            Rp {{ number_format($unit->nominal_iuran, 0, ',', '.') }} <span class="text-muted fw-normal">/ bulan</span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 text-muted small mb-2">
                                            @if ($unit->luas_m2)
                                                <span><i class="bi bi-arrows-fullscreen me-1"></i>{{ $unit->luas_m2 }} m&sup2;</span>
                                            @endif
                                            @if ($unit->kapasitas)
                                                <span><i class="bi bi-people me-1"></i>Maks {{ $unit->kapasitas }} org</span>
                                            @endif
                                        </div>
                                        @if (count($unit->fasilitasList()) > 0)
                                            <div class="d-flex flex-wrap gap-1 mb-3">
                                                @foreach (array_slice($unit->fasilitasList(), 0, 4) as $fas)
                                                    <span class="badge bg-light text-secondary border fw-normal">{{ $fas }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                    @guest
                                        <a href="{{ route('register', ['unit_id' => $unit->id]) }}" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                                            Daftar &amp; Lapor Diri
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
