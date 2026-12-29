@extends('tagihan.layouts.app')

@section('title', $isAdmin ? 'Manajemen Tagihan Iuran' : 'Tagihan Iuran Saya')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">
                <i class="bi bi-receipt-cutoff text-primary me-1"></i>
                {{ $isAdmin ? 'Manajemen Tagihan Iuran' : 'Tagihan Iuran Saya' }}
            </h3>
            <p class="text-muted mb-0 small">
                {{ $isAdmin ? 'Kelola tagihan bulanan unit, verifikasi transfer, dan rekap pembayaran.' : 'Pantau status tagihan bulanan dan unggah bukti transfer Anda.' }}
            </p>
        </div>

        @if ($isAdmin)
            <div class="d-flex flex-wrap gap-2">
                <div class="btn-group">
                    <a href="{{ route('tagihan.laporan-pdf', request()->only(['periode', 'status'])) }}"
                       class="btn btn-outline-danger">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Laporan PDF
                    </a>
                    <button type="button" class="btn btn-outline-danger dropdown-toggle dropdown-toggle-split"
                            data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="visually-hidden">Opsi Laporan PDF</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="{{ route('tagihan.laporan-pdf', request()->only(['periode', 'status'])) }}">
                                <i class="bi bi-download me-2"></i> Download Laporan PDF
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" target="_blank"
                               href="{{ route('tagihan.laporan-pdf', array_merge(request()->only(['periode', 'status']), ['preview' => 1])) }}">
                                <i class="bi bi-eye me-2"></i> Preview di Browser
                            </a>
                        </li>
                    </ul>
                </div>
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalGenerate">
                    <i class="bi bi-calendar-plus me-1"></i> Generate Bulanan
                </button>
                <a href="{{ route('tagihan.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Tagihan
                </a>
            </div>
        @endif
    </div>

    {{-- Ringkasan Nominal --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Total Tagihan</div>
                    <h5 class="fw-bold mb-0 text-primary">
                        Rp {{ number_format($ringkasan['total_nominal'], 0, ',', '.') }}
                    </h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Sudah Lunas</div>
                    <h5 class="fw-bold mb-0 text-success">
                        Rp {{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}
                    </h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Belum Lunas</div>
                    <h5 class="fw-bold mb-0 text-danger">
                        Rp {{ number_format($ringkasan['total_belum_lunas'], 0, ',', '.') }}
                    </h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small mb-1">Menunggu Verifikasi</div>
                    <h5 class="fw-bold mb-0 text-status-warning">
                        {{ $ringkasan['menunggu_verifikasi'] }} Tagihan
                    </h5>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter & Pencarian --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tagihan.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-4">
                    <label for="search" class="form-label small fw-semibold">{{ $isAdmin ? 'Cari Unit / Penghuni' : 'Cari Tagihan' }}</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                           class="form-control" placeholder="{{ $isAdmin ? 'Nama unit, penghuni, periode...' : 'Cari periode tagihan...' }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label for="periode" class="form-label small fw-semibold">Filter Periode</label>
                    <select name="periode" id="periode" class="form-select">
                        <option value="">Semua Periode</option>
                        @foreach ($daftarPeriode as $itemPeriode)
                            <option value="{{ $itemPeriode }}" @selected(request('periode') === $itemPeriode)>
                                {{ $itemPeriode }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-3">
                    <label for="status" class="form-label small fw-semibold">Filter Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum Bayar</option>
                        <option value="menunggu_verifikasi" @selected(request('status') === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                        <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                    </select>
                </div>

                <div class="col-12 col-xl-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill text-nowrap">
                        <i class="bi bi-funnel me-1"></i> Terapkan
                    </button>
                    <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary text-nowrap">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel Tagihan --}}
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Unit / Kamar</th>
                        @if ($isAdmin)
                            <th>Penghuni</th>
                        @endif
                        <th>Periode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Tanggal Bayar</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tagihans as $tagihan)
                        <tr>
                            <td>{{ $tagihans->firstItem() + $loop->index }}</td>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $tagihan->unit->nama_unit }}</div>
                                <small class="text-muted text-capitalize">{{ $tagihan->unit->tipe }}</small>
                            </td>
                            @if ($isAdmin)
                                <td>
                                    <div>{{ $tagihan->user->name }}</div>
                                    <small class="text-muted">{{ $tagihan->user->no_hp ?? '-' }}</small>
                                </td>
                            @endif
                            <td class="text-nowrap">{{ $tagihan->periode }}</td>
                            <td class="fw-semibold tabular-nums text-nowrap">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</td>
                            <td>
                                @if ($tagihan->status === 'lunas')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle me-1"></i> Lunas
                                    </span>
                                @elseif ($tagihan->status === 'menunggu_verifikasi')
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="bi bi-hourglass-split me-1"></i> Menunggu Verifikasi
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-exclamation-circle me-1"></i> Belum Bayar
                                    </span>
                                @endif
                            </td>
                            <td>
                                {{ $tagihan->tanggal_bayar ? $tagihan->tanggal_bayar->format('d M Y, H:i') : '-' }}
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1">
                                    <a href="{{ route('tagihan.show', $tagihan) }}" class="btn btn-sm btn-outline-primary" title="Detail">
                                        <i class="bi bi-eye"></i> {{ $isAdmin ? 'Detail' : ($tagihan->status === 'belum_bayar' ? 'Bayar' : 'Detail') }}
                                    </a>

                                    @if ($tagihan->status === 'lunas')
                                        <a href="{{ route('tagihan.kuitansi-pdf', $tagihan) }}"
                                           class="btn btn-sm btn-outline-success" title="Download Kuitansi PDF">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>
                                    @endif

                                    @if ($isAdmin)
                                        <a href="{{ route('tagihan.edit', $tagihan) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form action="{{ route('tagihan.destroy', $tagihan) }}" method="POST"
                                              class="form-confirm d-inline"
                                              data-title="Hapus Tagihan?"
                                              data-text="Tagihan {{ $tagihan->unit->nama_unit }} ({{ $tagihan->periode }}) akan dihapus permanen."
                                              data-confirm-text="Ya, Hapus">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 8 : 7 }}" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada data tagihan yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tagihans->hasPages())
            <div class="card-footer bg-white border-0 pt-3">
                {{ $tagihans->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>

    {{-- Modal Generate Tagihan Bulanan (Khusus Admin) --}}
    @if ($isAdmin)
        <div class="modal fade" id="modalGenerate" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('tagihan.generate') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-calendar-plus text-primary me-1"></i> Generate Tagihan Bulanan
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Sistem akan otomatis membuat tagihan untuk seluruh unit yang berstatus terisi sesuai nominal iuran masing-masing unit. Unit yang sudah memiliki tagihan pada periode tersebut akan dilewati.
                        </p>
                        <div class="mb-2">
                            <label for="generate_periode" class="form-label fw-semibold">Periode Tagihan</label>
                            <input type="text" name="periode" id="generate_periode" class="form-control"
                                   placeholder="Contoh: Januari 2027" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-lightning-charge me-1"></i> Buat Tagihan Massal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection