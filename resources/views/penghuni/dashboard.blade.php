@extends('layouts.dashboard')

@section('title', 'Dashboard Penghuni')
@section('page_title', 'Dashboard Saya')

@section('content')
@if (Auth::user()->status_lapor_rt !== 'tercatat_rt')
    <div class="saas-card p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2 border-start border-4 border-primary">
        <div class="d-flex align-items-center gap-3">
            <span class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                <i class="bi bi-person-vcard fs-5"></i>
            </span>
            <div>
                <div class="fw-bold small">
                    @if (Auth::user()->status_lapor_rt === 'menunggu_verifikasi')
                        Data Lapor Diri 1x24 Jam Menunggu Verifikasi RT/RW
                    @else
                        Lengkapi Data Lapor Diri Penduduk Nonpermanen (Permendagri 74/2022)
                    @endif
                </div>
                <div class="text-muted small">
                    @if (Auth::user()->status_lapor_rt === 'menunggu_verifikasi')
                        Data NIK &amp; asal daerah Anda sedang diperiksa pengelola untuk laporan ke RT/RW.
                    @else
                        Lengkapi NIK, asal daerah, dan kontak darurat di halaman Profil Saya untuk tertib lapor RT/RW.
                    @endif
                </div>
            </div>
        </div>
        <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm fw-semibold text-nowrap">
            {{ Auth::user()->status_lapor_rt === 'menunggu_verifikasi' ? 'Lihat / Ubah Data di Profil' : 'Lengkapi di Profil' }}
        </a>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 h-100">
            <div class="text-muted small mb-1">Unit Saya</div>
            <div class="d-flex flex-column gap-1">
                <span class="fs-6 fw-bold lh-sm">{{ $unit?->nama_unit ?? 'Belum Ada Unit' }}</span>
                <div>
                    <span class="status-pill status-pill-success">
                        <span class="dot"></span>{{ $unit ? ucfirst($unit->tipe) : 'Non-unit' }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 h-100">
            <div class="text-muted small mb-1">Laporan Saya</div>
            <div class="d-flex align-items-baseline justify-content-between">
                <span class="fs-3 fw-bold tabular-nums">{{ $stats['tiket'] }}</span>
                <span class="status-pill status-pill-info">
                    <span class="dot"></span>{{ $stats['tiket_aktif'] }} diproses
                </span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 h-100">
            <div class="text-muted small mb-1">Laporan Selesai</div>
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
            <div class="text-muted small mb-1">Tagihan Belum Lunas</div>
            <div class="d-flex align-items-baseline justify-content-between">
                <span class="fs-3 fw-bold tabular-nums">{{ $stats['iuran_belum'] }}</span>
                <span class="status-pill status-pill-success">
                    <span class="dot"></span>{{ $stats['iuran_lunas'] }} lunas
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="saas-card overflow-hidden h-100">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Laporan Fasilitas Saya</h6>
                <a href="{{ route('tickets.index') }}" class="text-primary small fw-semibold text-decoration-none">Semua Laporan &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-4">Judul Kendala</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTikets as $tiket)
                            <tr>
                                <td class="ps-4 fw-medium">{{ $tiket->judul }}</td>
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
                                    <a href="{{ route('tickets.show', $tiket) }}" class="btn btn-light border btn-sm">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Anda belum memiliki laporan fasilitas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="saas-card overflow-hidden h-100">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Tagihan Iuran Saya</h6>
                <a href="{{ route('tagihan.index') }}" class="text-primary small fw-semibold text-decoration-none">Semua Tagihan &rarr;</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse ($recentTagihans as $tagihan)
                    <div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold small">{{ $tagihan->periode }}</div>
                            <div class="text-muted small">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if ($tagihan->status === 'lunas')
                                <span class="status-pill status-pill-success"><span class="dot"></span>Lunas</span>
                                <a href="{{ route('tagihan.pdf', $tagihan) }}" class="btn btn-light border btn-sm" title="Kuitansi PDF">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                </a>
                            @elseif ($tagihan->status === 'menunggu_verifikasi')
                                <span class="status-pill status-pill-info"><span class="dot"></span>Verifikasi</span>
                            @else
                                <a href="{{ route('tagihan.show', $tagihan) }}" class="btn btn-primary btn-sm fw-semibold">Bayar</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-center text-muted small">Belum ada tagihan iuran untuk Anda.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
