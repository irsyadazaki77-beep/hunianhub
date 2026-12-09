@extends('layouts.app')

@section('title', 'Daftar Penghuni')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border shadow-sm overflow-hidden rounded-4">
                <div class="row g-0">
                    <div class="col-md-4 auth-split-panel text-white p-4 p-md-5 d-flex flex-column justify-content-between">
                        <div>
                            <span class="badge bg-primary mb-3">Registrasi Penghuni</span>
                            <h4 class="fw-bold mb-2">Bergabung di HunianHub</h4>
                            <p class="small text-white-50 mb-0">
                                Daftarkan akun penghuni dan pilih unit yang Anda tempati agar pengelola dapat memproses laporan dan iuran Anda lebih cepat.
                            </p>
                        </div>
                        <div class="small text-white-50 mt-4">
                            <i class="bi bi-shield-check text-primary me-1"></i> Data penghuni terlindungi dan hanya digunakan untuk administrasi hunian.
                        </div>
                    </div>

                    <div class="col-md-8 bg-white p-4 p-md-5">
                        <h4 class="fw-bold mb-1">Buat Akun Penghuni</h4>
                        <p class="text-muted small mb-4">Lengkapi informasi diri di bawah ini.</p>

                        @if ($errors->any())
                            <div class="alert alert-danger small">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('register') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" placeholder="Nama lengkap Anda" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="no_hp" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                                    <input type="text" class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="0812xxxxxxxx">
                                </div>
                                <div class="col-md-6">
                                    <label for="unit_id" class="form-label small fw-semibold">Pilih Unit / Kamar</label>
                                    <select class="form-select" id="unit_id" name="unit_id">
                                        <option value="">-- Pilih nanti / Belum ada --</option>
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}" @selected(old('unit_id', $selectedUnitId ?? '') == $unit->id)>
                                                {{ $unit->nama_unit }} ({{ ucfirst($unit->tipe) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="password" class="form-label small fw-semibold">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Min. 6 karakter" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password</label>
                                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                                Daftar Sekarang
                            </button>
                        </form>

                        <hr class="my-4">
                        <p class="text-center small text-muted mb-0">
                            Sudah punya akun? <a href="{{ route('login') }}" class="text-primary fw-semibold text-decoration-none">Masuk di sini</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
