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
                            <span class="badge bg-lime rounded-pill px-3 py-2 mb-3 text-wrap text-start lh-sm">Wajib Lapor 1x24 Jam &middot; Permendagri 74/2022</span>
                            <h4 class="fw-bold mb-2">Registrasi &amp; Lapor Diri</h4>
                            <p class="small text-white-50 mb-0">
                                Daftarkan akun penghuni sekaligus lengkapi data penduduk nonpermanen (NIK, asal daerah, &amp; kontak darurat) untuk pendataan RT/RW.
                            </p>
                        </div>
                        <div class="small text-white-50 mt-4">
                            <i class="bi bi-shield-check text-lime me-1"></i> Data kependudukan hanya dapat diakses oleh Anda dan Pengelola/RT untuk ketertiban lingkungan.
                        </div>
                    </div>

                    <div class="col-md-8 bg-white p-4 p-md-5">
                        <h4 class="fw-bold mb-1">Buat Akun Penghuni</h4>
                        <p class="text-muted small mb-4">Lengkapi informasi akun dan data diri nonpermanen Anda.</p>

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
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Sesuai KTP" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="no_hp" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                                    <input type="text" class="form-control @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="0812xxxxxxxx">
                                    @error('no_hp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="unit_id" class="form-label small fw-semibold">Pilih Unit / Kamar</label>
                                    <select class="form-select @error('unit_id') is-invalid @enderror" id="unit_id" name="unit_id">
                                        <option value="">-- Pilih nanti / Belum ada --</option>
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}" @selected(old('unit_id', $selectedUnitId ?? '') == $unit->id)>
                                                {{ $unit->nama_unit }} ({{ ucfirst($unit->tipe) }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('unit_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="border-top pt-3 mt-3 mb-3">
                                <div class="small fw-bold text-primary mb-2">
                                    <i class="bi bi-person-vcard me-1"></i>Data Lapor Diri Nonpermanen (Opsional saat daftar, bisa dilengkapi di Profil)
                                </div>
                                <div class="row g-3 mb-2">
                                    <div class="col-md-6">
                                        <label for="nik" class="form-label small fw-semibold">NIK (16 Digit)</label>
                                        <input type="text" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik') }}" minlength="16" maxlength="16" pattern="[0-9]{16}" inputmode="numeric" placeholder="3578xxxxxxxxxxxx">
                                        @error('nik')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="asal_daerah" class="form-label small fw-semibold">Asal Kota / Kabupaten</label>
                                        <input type="text" class="form-control @error('asal_daerah') is-invalid @enderror" id="asal_daerah" name="asal_daerah" value="{{ old('asal_daerah') }}" placeholder="Contoh: Malang, Jawa Timur">
                                        @error('asal_daerah')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row g-3 mb-2">
                                    <div class="col-md-6">
                                        <label for="status_penghuni" class="form-label small fw-semibold">Status</label>
                                        <select class="form-select @error('status_penghuni') is-invalid @enderror" id="status_penghuni" name="status_penghuni">
                                            <option value="">-- Pilih Status --</option>
                                            <option value="mahasiswa" @selected(old('status_penghuni') === 'mahasiswa')>Mahasiswa</option>
                                            <option value="pekerja" @selected(old('status_penghuni') === 'pekerja')>Pekerja</option>
                                            <option value="lainnya" @selected(old('status_penghuni') === 'lainnya')>Lainnya</option>
                                        </select>
                                        @error('status_penghuni')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="kontak_darurat" class="form-label small fw-semibold">Kontak Darurat (Orang Tua/Wali)</label>
                                        <input type="text" class="form-control @error('kontak_darurat') is-invalid @enderror" id="kontak_darurat" name="kontak_darurat" value="{{ old('kontak_darurat') }}" placeholder="0812xxxxxxxx (Ibu)">
                                        @error('kontak_darurat')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="tanggal_masuk" class="form-label small fw-semibold">Tanggal Masuk</label>
                                        <input type="date" class="form-control @error('tanggal_masuk') is-invalid @enderror" id="tanggal_masuk" name="tanggal_masuk" value="{{ old('tanggal_masuk', now()->toDateString()) }}">
                                        @error('tanggal_masuk')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="estimasi_selesai" class="form-label small fw-semibold">Estimasi Masa Tinggal s.d.</label>
                                        <input type="date" class="form-control @error('estimasi_selesai') is-invalid @enderror" id="estimasi_selesai" name="estimasi_selesai" value="{{ old('estimasi_selesai') }}">
                                        @error('estimasi_selesai')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                    <div class="input-group has-validation">
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Min. 6 karakter" required>
                                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Tampilkan password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password" required>
                                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="password_confirmation" aria-label="Tampilkan konfirmasi password">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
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
