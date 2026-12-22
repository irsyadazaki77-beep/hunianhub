@extends('layouts.app')

@section('title', 'Lupa Password')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="saas-card p-4 p-md-5">
                <h4 class="fw-bold mb-1">Lupa Password?</h4>
                <p class="text-muted small mb-4">Masukkan email terdaftar Anda. Kami akan mengirimkan tautan untuk mengatur ulang password.</p>

                @if (session('status'))
                    <div class="alert alert-success small">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@hunianhub.test" required autofocus>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                        Kirim Tautan Reset Password
                    </button>
                </form>

                <hr class="my-4">
                <p class="text-center small text-muted mb-0">
                    Ingat password Anda? <a href="{{ route('login') }}" class="text-primary fw-semibold text-decoration-none">Kembali ke Login</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
