@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5 text-center">
            <div class="saas-card p-5">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning mb-3" style="width: 64px; height: 64px;">
                    <i class="bi bi-compass fs-2"></i>
                </div>
                <h2 class="fw-bold text-dark mb-2">404 — Halaman Tidak Ditemukan</h2>
                <p class="text-muted small mb-4">
                    Alamat yang Anda buka tidak tersedia atau mungkin sudah dipindahkan.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary fw-semibold">
                            <i class="bi bi-speedometer2 me-1"></i>Kembali ke Dashboard
                        </a>
                    @endauth
                    <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-house-door me-1"></i>Ke Portal Hunian
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
