@extends('layouts.dashboard')

@section('title', 'Dashboard Penghuni')
@section('page_title', 'Dashboard Saya')

@section('content')
@php
    $currentUser = $user ?? Auth::user();
    $stepDisetor = in_array($currentUser->status_lapor_rt, ['menunggu_verifikasi', 'tercatat_rt'], true);
    $stepDiverifikasi = $currentUser->status_lapor_rt === 'tercatat_rt';
    $stepDiserahkan = $stepDiverifikasi && $currentUser->penyerahanRt !== null;
    $stepBukti = $stepDiverifikasi;
    $completedSteps = ($stepDisetor ? 1 : 0) + ($stepDiverifikasi ? 1 : 0) + ($stepDiserahkan ? 1 : 0) + ($stepBukti ? 1 : 0);
@endphp

<!-- Prioritas 1: Timeline Status Lapor Diri RT/RW 4 Tahap -->
<div class="saas-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0"><i class="bi bi-person-vcard me-1"></i>Status Lapor Diri Penduduk Nonpermanen (Permendagri 74/2022)</h6>
            <div class="text-muted small">Jejak transparan data Anda mulai dari pengisian hingga penyerahan resmi ke RT/RW.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="status-pill {{ $stepBukti ? 'status-pill-success' : ($stepDisetor ? 'status-pill-info' : 'status-pill-warning') }}">
                <span class="dot"></span>{{ $completedSteps }}/4 Tahap
            </span>
            @if ($stepBukti)
                <a href="{{ route('penghuni.surat-lapor') }}" class="btn btn-lime btn-pill btn-sm px-3 fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Unduh Bukti PDF
                </a>
            @else
                <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-pill btn-sm px-3 fw-semibold">
                    {{ $stepDisetor ? 'Lihat / Ubah Data' : 'Lengkapi di Profil' }}
                </a>
            @endif
        </div>
    </div>

    <div class="row g-2 g-md-3">
        <div class="col-6 col-lg-3">
            <div class="p-3 rounded-4 h-100 border {{ $stepDisetor ? 'bg-light border-dark' : 'bg-white' }}">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 {{ $stepDisetor ? 'bg-lime text-dark' : 'bg-light text-muted border' }}" style="width: 24px; height: 24px;">
                        @if ($stepDisetor)<i class="bi bi-check-lg"></i>@else 1 @endif
                    </span>
                    <span class="fw-semibold small">Data Disetor</span>
                </div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    {{ $stepDisetor ? 'NIK & asal daerah lengkap.' : 'Isi NIK & asal daerah di Profil.' }}
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 rounded-4 h-100 border {{ $stepDiverifikasi ? 'bg-light border-dark' : 'bg-white' }}">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 {{ $stepDiverifikasi ? 'bg-lime text-dark' : 'bg-light text-muted border' }}" style="width: 24px; height: 24px;">
                        @if ($stepDiverifikasi)<i class="bi bi-check-lg"></i>@else 2 @endif
                    </span>
                    <span class="fw-semibold small">Diverifikasi Pengelola</span>
                </div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    {{ $stepDiverifikasi ? 'Data telah diverifikasi pengelola.' : ($stepDisetor ? 'Menunggu pemeriksaan 1x24 jam.' : 'Menunggu data disetor.') }}
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 rounded-4 h-100 border {{ $stepDiserahkan ? 'bg-light border-dark' : 'bg-white' }}">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 {{ $stepDiserahkan ? 'bg-lime text-dark' : 'bg-light text-muted border' }}" style="width: 24px; height: 24px;">
                        @if ($stepDiserahkan)<i class="bi bi-check-lg"></i>@else 3 @endif
                    </span>
                    <span class="fw-semibold small">Diserahkan ke RT/RW</span>
                </div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    @if ($stepDiserahkan)
                        <span class="fw-semibold text-dark tabular-nums">{{ $currentUser->penyerahanRt->nomor_surat }}</span><br>
                        Setor {{ $currentUser->penyerahanRt->tanggal_setor?->format('d/m/Y') }} &middot; {{ $currentUser->penyerahanRt->tujuan_rt }}
                    @elseif ($stepDiverifikasi)
                        Menunggu jadwal setor batch ke RT/RW.
                    @else
                        Menunggu tahap verifikasi selesai.
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 rounded-4 h-100 border {{ $stepBukti ? 'bg-light border-dark' : 'bg-white' }}">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 {{ $stepBukti ? 'bg-lime text-dark' : 'bg-light text-muted border' }}" style="width: 24px; height: 24px;">
                        @if ($stepBukti)<i class="bi bi-check-lg"></i>@else 4 @endif
                    </span>
                    <span class="fw-semibold small">Surat Bukti Terbit</span>
                </div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    {{ $stepBukti ? 'Bukti lapor diri PDF siap diunduh.' : 'Tersedia setelah diverifikasi.' }}
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="bento-lime-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="bento-chip"><span class="dot"></span>Unit Saya</span>
                <i class="bi bi-door-open fs-5"></i>
            </div>
            <div class="d-flex flex-column gap-1">
                <span class="fs-5 fw-bold lh-sm">{{ $unit?->nama_unit ?? 'Belum Ada Unit' }}</span>
                <span class="small fw-medium" style="color: #27272a;">{{ $unit ? ucfirst($unit->tipe) : 'Non-unit' }}</span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Laporan Saya</span>
                <span class="bento-icon-box"><i class="bi bi-ticket-detailed"></i></span>
            </div>
            <div class="d-flex align-items-baseline justify-content-between gap-2">
                <span class="fs-2 fw-bold tabular-nums">{{ $stats['tiket'] }}</span>
                <span class="status-pill status-pill-info">
                    <span class="dot"></span>{{ $stats['tiket_aktif'] }} diproses
                </span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Laporan Selesai</span>
                <span class="bento-icon-box"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="d-flex align-items-baseline justify-content-between gap-2">
                <span class="fs-2 fw-bold tabular-nums">{{ $stats['tiket_selesai'] }}</span>
                <span class="status-pill status-pill-success">
                    <span class="dot"></span>Tuntas
                </span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3 p-xl-4 h-100 d-flex flex-column justify-content-between">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="text-muted small fw-medium">Tagihan Belum Lunas</span>
                <span class="bento-icon-box"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="d-flex align-items-baseline justify-content-between gap-2">
                <span class="fs-2 fw-bold tabular-nums">{{ $stats['iuran_belum'] }}</span>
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
