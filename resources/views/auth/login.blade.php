@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card border shadow-sm overflow-hidden rounded-4">
                <div class="row g-0">
                    <div class="col-md-5 auth-split-panel text-white p-4 p-md-5 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge bg-lime rounded-pill px-3 py-2 mb-3">Portal Penghuni &amp; Pengelola</span>
                            <h4 class="fw-bold mb-2">Selamat Datang Kembali</h4>
                            <p class="small text-white-50 mb-0">
                                Masuk untuk memantau laporan kerusakan fasilitas, riwayat penanganan, dan status iuran bulanan Anda.
                            </p>
                        </div>
                        <div class="bg-white bg-opacity-10 rounded-3 p-3 small mt-4">
                            <div class="fw-semibold text-white mb-1"><i class="bi bi-key me-1"></i>Akun Demo</div>
                            <div class="text-white-50">Admin: <code class="text-light">admin@hunianhub.test</code></div>
                            <div class="text-white-50">Penghuni: <code class="text-light">budi@hunianhub.test</code></div>
                            <div class="text-white-50">Password: <code class="text-light">password</code></div>
                        </div>
                    </div>

                    <div class="col-md-7 bg-white p-4 p-md-5">
                        <h4 class="fw-bold mb-1">Masuk ke HunianHub</h4>
                        <p class="text-muted small mb-4">Masukkan email dan password akun Anda.</p>

                        @if ($errors->any())
                            <div class="alert alert-danger small">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@hunianhub.test" required autofocus>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-group has-validation">
                                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Masukkan password" required>
                                    <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Tampilkan password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="mb-4 d-flex justify-content-between align-items-center">
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label small" for="remember">Ingat saya</label>
                                </div>
                                <a href="{{ route('password.request') }}" class="small text-primary text-decoration-none fw-medium">Lupa password?</a>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                                Masuk Sekarang
                            </button>
                        </form>

                        <hr class="my-4">
                        <p class="text-center small text-muted mb-0">
                            Belum punya akun? <a href="{{ route('register') }}" class="text-primary fw-semibold text-decoration-none">Daftar sebagai Penghuni</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
