@extends('layouts.dashboard')

@section('title', 'Detail Unit')
@section('page_title', 'Detail Unit: ' . $unit->nama_unit)

@section('content')
<div class="mb-3">
    <a href="{{ route('units.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Unit
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold border-0 pt-3">
                <i class="bi bi-building text-primary me-2"></i>Informasi Unit
            </div>
            <div class="card-body">
                <table class="table table-borderless table-sm mb-0">
                    <tr>
                        <td class="text-muted">Nama Unit</td>
                        <td class="fw-bold text-end">{{ $unit->nama_unit }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tipe</td>
                        <td class="text-end"><span class="badge bg-secondary text-uppercase">{{ $unit->tipe }}</span></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Status</td>
                        <td class="text-end">
                            <span class="badge {{ $unit->status === 'terisi' ? 'bg-success' : 'bg-warning text-dark' }} text-uppercase">
                                {{ $unit->status }}
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Nominal Iuran</td>
                        <td class="fw-semibold text-end">Rp {{ number_format($unit->nominal_iuran, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Total Tiket</td>
                        <td class="fw-semibold text-end">{{ $unit->tiket_laporans_count }} laporan</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Total Tagihan</td>
                        <td class="fw-semibold text-end">{{ $unit->tagihan_iurans_count }} tagihan</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold border-0 pt-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people-fill text-primary me-2"></i>Daftar Penghuni Unit ({{ $unit->users->count() }})</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Nama Penghuni</th>
                                <th>Email</th>
                                <th>No. HP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($unit->users as $index => $user)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="fw-semibold">{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>{{ $user->no_hp ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Belum ada penghuni yang terdaftar di unit ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
