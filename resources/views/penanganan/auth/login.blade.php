@extends('penanganan.layouts.app')

@section('title', 'Login Sementara')

@section('content')
<div class="row justify-content-center mt-4">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="text-center mb-3">
                    <i class="bi bi-buildings fs-1 text-primary"></i>
                    <h4 class="fw-bold mt-2 mb-0">HunianHub</h4>
                    <p class="text-muted small">Login Sementara (Uji Coba Modul Tracking &amp; Penanganan)</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger small">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </form>

                <hr class="my-4">
                <p class="text-muted small mb-2 fw-semibold">Akun Seeder (password: <code>password</code>):</p>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-outline-warning btn-sm text-dark" onclick="isiLogin('admin@hunianhub.test')">
                        Isi Akun Admin (admin@hunianhub.test)
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm text-dark" onclick="isiLogin('budi@hunianhub.test')">
                        Isi Akun Penghuni (budi@hunianhub.test)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function isiLogin(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'password';
    }
</script>
@endpush
