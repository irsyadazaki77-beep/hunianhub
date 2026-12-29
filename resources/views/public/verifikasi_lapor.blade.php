@extends('layouts.app')

@section('title', 'Verifikasi Keaslian Bukti Lapor')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            @if (! $valid)
                <div class="saas-card p-4 p-md-5 text-center">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 64px; height: 64px; background-color: #fee2e2; color: #991b1b;">
                        <i class="bi bi-shield-x fs-2"></i>
                    </div>
                    <h4 class="fw-bold mb-2">Kode Verifikasi Tidak Valid</h4>
                    <p class="text-muted small mb-4">
                        Maaf, tautan atau kode QR ini tidak cocok dengan catatan penduduk nonpermanen mana pun di sistem <strong>HunianHub</strong>. Pastikan Anda memindai QR resmi dari Surat Bukti Lapor Diri.
                    </p>
                    <a href="{{ route('home') }}" class="btn btn-primary btn-pill px-4 fw-semibold">
                        <i class="bi bi-house-door me-1"></i>Kembali ke Portal
                    </a>
                </div>
            @else
                @php
                    $isAktif = $user->unit_id !== null;
                    $isTercatat = $user->status_lapor_rt === 'tercatat_rt';
                    $isMenunggu = $user->status_lapor_rt === 'menunggu_verifikasi';
                    $shortCode = 'HH-'.strtoupper(substr((string) $user->kode_verifikasi_lapor, 0, 8));
                @endphp
                <div class="saas-card overflow-hidden">
                    <div class="p-4 text-center" style="background-color: #111111; color: #ffffff;">
                        <span class="badge bg-lime rounded-pill px-3 py-2 mb-3 fw-semibold">
                            <i class="bi bi-patch-check-fill me-1"></i>Dokumen Resmi HunianHub
                        </span>
                        <h4 class="fw-bold mb-1">Verifikasi Bukti Lapor Diri</h4>
                        <div class="small text-white-50">
                            Penduduk Nonpermanen &middot; Permendagri No. 74 Tahun 2022
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="text-center mb-4">
                            @if ($isTercatat && $isAktif)
                                <span class="status-pill status-pill-success px-3 py-2">
                                    <span class="dot"></span>Aktif &amp; Tercatat di RT/RW
                                </span>
                            @elseif ($isTercatat && ! $isAktif)
                                <span class="status-pill status-pill-info px-3 py-2">
                                    <span class="dot"></span>Sudah Check-out (Riwayat Tercatat RT)
                                </span>
                            @elseif ($isMenunggu)
                                <span class="status-pill status-pill-warning px-3 py-2">
                                    <span class="dot"></span>Menunggu Verifikasi Pengelola
                                </span>
                            @else
                                <span class="status-pill status-pill-danger px-3 py-2">
                                    <span class="dot"></span>Belum Lapor Diri
                                </span>
                            @endif
                        </div>

                        <div class="border rounded-4 p-3 bg-light mb-3">
                            <div class="row g-3 small">
                                <div class="col-sm-6">
                                    <div class="text-muted">Nama Penghuni</div>
                                    <div class="fw-bold text-dark fs-6">{{ $user->name }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="text-muted">Status Unit / Hunian</div>
                                    <div class="fw-semibold text-dark">
                                        @if ($user->unit)
                                            {{ $user->unit->nama_unit }}
                                            <span class="badge bg-lime rounded-pill ms-1" style="font-size: 0.62rem;">Aktif</span>
                                        @else
                                            Sudah Check-out / Non-unit
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="text-muted">Asal Daerah</div>
                                    <div class="fw-semibold text-dark">{{ $user->asal_daerah ?? '-' }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="text-muted">Status Penghuni</div>
                                    <div class="fw-semibold text-dark">{{ $user->status_penghuni ? ucfirst($user->status_penghuni) : '-' }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="text-muted">Tanggal Masuk</div>
                                    <div class="fw-semibold text-dark tabular-nums">{{ $user->tanggal_masuk?->format('d/m/Y') ?? '-' }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="text-muted">Estimasi Masa Tinggal</div>
                                    <div class="fw-semibold text-dark tabular-nums">{{ $user->estimasi_selesai?->format('d/m/Y') ?? '-' }}</div>
                                </div>
                            </div>
                        </div>

                        @if ($user->penyerahanRt)
                            <div class="border rounded-4 p-3 mb-3" style="background-color: #eefad5; border-color: #a8e448 !important;">
                                <div class="small fw-bold text-dark mb-1">
                                    <i class="bi bi-send-check me-1"></i>Batch Penyerahan Data ke {{ $user->penyerahanRt->tujuan_rt }}
                                </div>
                                <div class="small text-dark">
                                    No. Surat: <strong class="tabular-nums">{{ $user->penyerahanRt->nomor_surat }}</strong> &middot;
                                    Disetor: <strong>{{ $user->penyerahanRt->tanggal_setor?->format('d/m/Y') }}</strong>
                                </div>
                            </div>
                        @else
                            <div class="border rounded-4 p-3 mb-3 bg-white small text-muted">
                                <i class="bi bi-clock me-1"></i>Belum masuk batch penyerahan surat pengantar RT/RW.
                            </div>
                        @endif

                        <div class="small text-muted d-flex align-items-start gap-2 mb-3">
                            <i class="bi bi-shield-lock text-dark mt-1 flex-shrink-0"></i>
                            <span>
                                Demi perlindungan data pribadi (<strong>UU PDP No. 27 Tahun 2022</strong>), NIK penuh, nomor HP, email, dan foto KTP tidak ditampilkan pada halaman verifikasi publik ini.
                            </span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-3 border-top small text-muted">
                            <span>Kode: <strong class="tabular-nums text-dark">{{ $shortCode }}</strong></span>
                            <a href="{{ route('home') }}" class="text-dark fw-semibold text-decoration-none">Portal HunianHub &rarr;</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
