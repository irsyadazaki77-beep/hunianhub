@extends('layouts.dashboard')

@section('title', 'Profil Saya')
@section('page_title', 'Profil & Lapor Diri Nonpermanen')

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="saas-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-person-gear text-primary me-2"></i>Informasi Akun &amp; Lapor Diri
                </h6>
                @if ($user->role === 'penghuni')
                    @if ($user->status_lapor_rt === 'tercatat_rt')
                        <span class="status-pill status-pill-success"><span class="dot"></span>Tercatat RT/RW</span>
                    @elseif ($user->status_lapor_rt === 'menunggu_verifikasi')
                        <span class="status-pill status-pill-info"><span class="dot"></span>Menunggu Verifikasi RT</span>
                    @else
                        <span class="status-pill status-pill-warning"><span class="dot"></span>Belum Lapor Diri</span>
                    @endif
                @endif
            </div>

            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control bg-light" value="{{ $user->email }}" disabled>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="no_hp" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" placeholder="0812xxxxxxxx">
                    </div>
                    @if ($user->role === 'penghuni')
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Unit / Kamar</label>
                            <input type="text" class="form-control bg-light" value="{{ $user->unit ? $user->unit->nama_unit . ' (' . ucfirst($user->unit->tipe) . ')' : 'Belum menempati unit' }}" disabled>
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
                                <input type="text" class="form-control" id="nik" name="nik" value="{{ old('nik', $user->nik) }}" maxlength="16" placeholder="3578xxxxxxxxxxxx">
                            </div>
                            <div class="col-md-6">
                                <label for="asal_daerah" class="form-label small fw-semibold">Asal Daerah (Sesuai KTP)</label>
                                <input type="text" class="form-control" id="asal_daerah" name="asal_daerah" value="{{ old('asal_daerah', $user->asal_daerah) }}" placeholder="Malang, Jawa Timur">
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="status_penghuni" class="form-label small fw-semibold">Status Penghuni</label>
                                <select class="form-select" id="status_penghuni" name="status_penghuni">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="mahasiswa" @selected(old('status_penghuni', $user->status_penghuni) === 'mahasiswa')>Mahasiswa</option>
                                    <option value="pekerja" @selected(old('status_penghuni', $user->status_penghuni) === 'pekerja')>Pekerja</option>
                                    <option value="lainnya" @selected(old('status_penghuni', $user->status_penghuni) === 'lainnya')>Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="kontak_darurat" class="form-label small fw-semibold">Kontak Darurat</label>
                                <input type="text" class="form-control" id="kontak_darurat" name="kontak_darurat" value="{{ old('kontak_darurat', $user->kontak_darurat) }}" placeholder="0812xxxxxxxx (Orang Tua)">
                            </div>
                        </div>
                    </div>
                @endif

                <button type="submit" class="btn btn-primary fw-semibold">
                    <i class="bi bi-save me-1"></i>Simpan Profil &amp; Lapor Diri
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
                    <label for="current_password" class="form-label small fw-semibold">Password Saat Ini</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Password Baru</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Min. 6 karakter" required>
                </div>
                <div class="mb-3">
                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                </div>
                <button type="submit" class="btn btn-outline-primary fw-semibold">
                    <i class="bi bi-key me-1"></i>Perbarui Password
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
