@extends('layouts.app')

@section('title', 'Sesi Berakhir')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5 text-center">
            <div class="saas-card p-5">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-info-subtle text-info mb-3" style="width: 64px; height: 64px;">
                    <i class="bi bi-clock-history fs-2"></i>
                </div>
                <h2 class="fw-bold text-dark mb-2">419 — Sesi Berakhir</h2>
                <p class="text-muted small mb-4">
                    Halaman ini sudah terlalu lama tidak aktif. Silakan muat ulang halaman atau masuk kembali.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ url()->previous() }}" class="btn btn-primary fw-semibold">
                        <i class="bi bi-arrow-clockwise me-1"></i>Muat Ulang
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Masuk Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
