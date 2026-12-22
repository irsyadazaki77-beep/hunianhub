@extends('layouts.dashboard')

@section('title', 'Profil Saya')
@section('page_title', Auth::user()->role === 'admin' ? 'Profil Akun Pengelola' : 'Profil & Lapor Diri Nonpermanen')

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="saas-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-person-gear text-primary me-2"></i>{{ $user->role === 'admin' ? 'Informasi Akun Pengelola' : 'Informasi Akun & Lapor Diri' }}
                </h6>
                @if ($user->role === 'penghuni')
                    @if ($user->status_lapor_rt === 'tercatat_rt')
                        <span class="status-pill status-pill-success text-nowrap"><span class="dot"></span>Tercatat RT/RW</span>
                    @elseif ($user->status_lapor_rt === 'menunggu_verifikasi')
                        <span class="status-pill status-pill-info text-nowrap"><span class="dot"></span>Menunggu Verifikasi RT</span>
                    @else
                        <span class="status-pill status-pill-warning text-nowrap"><span class="dot"></span>Belum Lapor Diri</span>
                    @endif
                @endif
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label small fw-semibold">Email</label>
                        <input type="email" id="email" class="form-control bg-light" value="{{ $user->email }}" disabled>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="no_hp" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" class="form-control @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" placeholder="0812xxxxxxxx">
                        @error('no_hp')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    @if ($user->role === 'penghuni')
                        @php
                            $unitLabel = $user->unit ? $user->unit->nama_unit . ' (' . ucfirst($user->unit->tipe) . ')' : 'Belum menempati unit';
                        @endphp
                        <div class="col-md-6">
                            <label for="unit_display" class="form-label small fw-semibold">Unit / Kamar</label>
                            <input type="text" id="unit_display" class="form-control bg-light" value="{{ $unitLabel }}" title="{{ $unitLabel }}" disabled>
                        </div>
                    @endif
                </div>

                @if ($user->role === 'penghuni')
                    <div class="border-top pt-3 mt-3 mb-3">
                        <div class="small fw-bold text-primary mb-2">
                            <i class="bi bi-person-vcard me-1"></i>Data Penduduk Nonpermanen (Permendagri No. 74 Tahun 2022)
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="nik" class="form-label small fw-semibold">NIK (16 Digit)</label>
                                <input type="text" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik', $user->nik) }}" minlength="16" maxlength="16" pattern="[0-9]{16}" inputmode="numeric" placeholder="3578xxxxxxxxxxxx">
                                @error('nik')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="asal_daerah" class="form-label small fw-semibold">Asal Daerah (Sesuai KTP)</label>
                                <input type="text" class="form-control @error('asal_daerah') is-invalid @enderror" id="asal_daerah" name="asal_daerah" value="{{ old('asal_daerah', $user->asal_daerah) }}" placeholder="Malang, Jawa Timur">
                                @error('asal_daerah')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="status_penghuni" class="form-label small fw-semibold">Status Penghuni</label>
                                <select class="form-select @error('status_penghuni') is-invalid @enderror" id="status_penghuni" name="status_penghuni">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="mahasiswa" @selected(old('status_penghuni', $user->status_penghuni) === 'mahasiswa')>Mahasiswa</option>
                                    <option value="pekerja" @selected(old('status_penghuni', $user->status_penghuni) === 'pekerja')>Pekerja</option>
                                    <option value="lainnya" @selected(old('status_penghuni', $user->status_penghuni) === 'lainnya')>Lainnya</option>
                                </select>
                                @error('status_penghuni')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="kontak_darurat" class="form-label small fw-semibold">Kontak Darurat</label>
                                <input type="text" class="form-control @error('kontak_darurat') is-invalid @enderror" id="kontak_darurat" name="kontak_darurat" value="{{ old('kontak_darurat', $user->kontak_darurat) }}" placeholder="0812xxxxxxxx (Orang Tua)">
                                @error('kontak_darurat')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="tanggal_masuk" class="form-label small fw-semibold">Tanggal Masuk</label>
                                <input type="date" class="form-control @error('tanggal_masuk') is-invalid @enderror" id="tanggal_masuk" name="tanggal_masuk" value="{{ old('tanggal_masuk', $user->tanggal_masuk?->toDateString()) }}">
                                @error('tanggal_masuk')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="estimasi_selesai" class="form-label small fw-semibold">Estimasi Masa Tinggal s.d.</label>
                                <input type="date" class="form-control @error('estimasi_selesai') is-invalid @enderror" id="estimasi_selesai" name="estimasi_selesai" value="{{ old('estimasi_selesai', $user->estimasi_selesai?->toDateString()) }}">
                                @error('estimasi_selesai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="mb-2">
                            <label for="foto_ktp" class="form-label small fw-semibold">
                                Foto KTP (Opsional, Tersimpan Privat)
                            </label>
                            <input type="file" class="form-control @error('foto_ktp') is-invalid @enderror" id="foto_ktp" name="foto_ktp" accept=".jpg,.jpeg,.png,.webp">
                            @error('foto_ktp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text small d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1">
                                <span><i class="bi bi-lock me-1"></i>Maks. 2 MB (JPG/PNG/WEBP). Hanya dapat diakses Anda &amp; Admin.</span>
                                @if ($user->foto_ktp_path)
                                    <a href="{{ route('ktp.show', $user) }}" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">
                                        <i class="bi bi-eye me-1"></i>Lihat KTP Terunggah
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="bi bi-save me-1"></i>{{ $user->role === 'admin' ? 'Simpan Profil' : 'Simpan Profil & Lapor Diri' }}
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="saas-card p-4 h-100">
            <h6 class="fw-bold mb-3 pb-2 border-bottom">
                <i class="bi bi-shield-lock text-primary me-2"></i>Ubah Password
            </h6>
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-semibold">Password Saat Ini <span class="text-danger">*</span></label>
                    <div class="input-group has-validation">
                        <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" required>
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="current_password" aria-label="Tampilkan password saat ini">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
                    <div class="input-group has-validation">
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Min. 6 karakter" required>
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="password" aria-label="Tampilkan password baru">
                            <i class="bi bi-eye"></i>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="mb-3">
                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="password_confirmation" aria-label="Tampilkan konfirmasi password baru">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-outline-primary fw-semibold">
                    <i class="bi bi-key me-1"></i>Perbarui Password
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
