@extends('layouts.dashboard')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold border-0 pt-3">
                <i class="bi bi-person-gear text-primary me-2"></i>Informasi Akun
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" class="form-control bg-light" value="{{ $user->email }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label for="no_hp" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" class="form-control" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" placeholder="0812xxxxxxxx">
                    </div>
                    @if ($user->role === 'penghuni')
                        <div class="mb-3">
                            <label for="unit_id" class="form-label small fw-semibold">Unit / Kamar</label>
                            <select class="form-select" id="unit_id" name="unit_id">
                                <option value="">-- Belum memilih unit --</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" @selected(old('unit_id', $user->unit_id) == $unit->id)>
                                        {{ $unit->nama_unit }} ({{ ucfirst($unit->tipe) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-save me-1"></i>Simpan Profil
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold border-0 pt-3">
                <i class="bi bi-shield-lock text-primary me-2"></i>Ubah Password
            </div>
            <div class="card-body">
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
</div>
@endsection
