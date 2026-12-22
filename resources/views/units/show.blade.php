@extends('layouts.dashboard')

@section('title', 'Detail Unit')
@section('page_title', 'Detail Unit: ' . $unit->nama_unit)

@section('content')
<div class="mb-3">
    <a href="{{ route('units.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Unit
    </a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="saas-card overflow-hidden h-100">
            @if ($unit->foto_path)
                <img src="{{ asset('storage/' . $unit->foto_path) }}" alt="{{ $unit->nama_unit }}" class="w-100 object-fit-cover" style="height: 180px;">
            @endif
            <div class="p-4">
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-building text-primary me-2"></i>Informasi Unit
                </h6>
                <table class="table table-borderless table-sm mb-3">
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
                        <td class="fw-semibold text-end tabular-nums">Rp {{ number_format($unit->nominal_iuran, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Luas / Kapasitas</td>
                        <td class="fw-semibold text-end">
                            {{ $unit->luas_m2 ? $unit->luas_m2 . ' m²' : '-' }} &middot; {{ $unit->kapasitas ?? 1 }} org
                        </td>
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

                @if (count($unit->fasilitasList()) > 0)
                    <div class="border-top pt-3">
                        <div class="small fw-semibold text-muted mb-2">Fasilitas</div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($unit->fasilitasList() as $fas)
                                <span class="badge bg-light text-dark border fw-normal">{{ $fas }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="saas-card overflow-hidden mb-4">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Penghuni Aktif ({{ $unit->users->count() }})</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-4">No</th>
                            <th>Nama Penghuni</th>
                            <th>Email</th>
                            <th>No. HP</th>
                            <th>Tgl Masuk</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unit->users as $index => $user)
                            <tr>
                                <td class="ps-4">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->no_hp ?? '-' }}</td>
                                <td class="small text-muted">{{ $user->tanggal_masuk?->format('d M Y') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada penghuni yang menempati unit ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="saas-card overflow-hidden">
            <div class="px-4 py-3 border-bottom">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Masuk / Keluar Unit</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-4">Penghuni</th>
                            <th>Masuk</th>
                            <th>Keluar</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unit->riwayatHunians as $rh)
                            <tr>
                                <td class="ps-4 fw-medium">{{ $rh->user->name ?? '-' }}</td>
                                <td class="small">{{ $rh->tanggal_masuk?->format('d M Y') ?? '-' }}</td>
                                <td class="small">{{ $rh->tanggal_keluar?->format('d M Y') ?? '-' }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase">{{ $rh->status }}</span>
                                </td>
                                <td class="small text-muted">{{ $rh->catatan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3 small">Belum ada riwayat hunian tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="saas-card overflow-hidden h-100">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-ticket-detailed text-primary me-2"></i>Tiket Laporan Terbaru</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-4">Judul</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unit->tiketLaporans as $tiket)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium">{{ $tiket->judul }}</div>
                                    <div class="small text-muted">{{ $tiket->user->name ?? '-' }} &middot; {{ strtoupper($tiket->kategori) }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase">{{ $tiket->status }}</span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('penanganan.tiket.show', $tiket) }}" class="btn btn-light border btn-sm">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4 small">Belum ada tiket laporan untuk unit ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="saas-card overflow-hidden h-100">
            <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-receipt text-primary me-2"></i>Tagihan Iuran Terbaru</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted text-uppercase">
                        <tr>
                            <th class="ps-4">Periode</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unit->tagihanIurans as $tagihan)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-medium">{{ $tagihan->periode }}</div>
                                    <div class="small text-muted">{{ $tagihan->user->name ?? '-' }}</div>
                                </td>
                                <td class="small tabular-nums text-nowrap">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase">{{ str_replace('_', ' ', $tagihan->status) }}</span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('tagihan.show', $tagihan) }}" class="btn btn-light border btn-sm">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4 small">Belum ada tagihan iuran untuk unit ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
