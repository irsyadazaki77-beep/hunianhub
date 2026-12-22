@extends('layouts.dashboard')

@section('title', 'Penduduk Nonpermanen')
@section('page_title', 'Pendataan Penduduk Nonpermanen (RT/RW)')

@section('content')
@if (($overdueCount ?? 0) > 0)
    <div class="alert alert-warning border-warning-subtle d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0"></i>
        <div class="small">
            <strong>{{ $overdueCount }} penghuni</strong> melewati batas waktu wajib lapor <strong>1x24 jam</strong> (status <em>Belum Lapor</em>). Mohon segera tindak lanjuti.
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3">
            <div class="text-muted small mb-1">Total Penghuni</div>
            <div class="fs-3 fw-bold tabular-nums">{{ $summary['total'] }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3">
            <div class="text-muted small mb-1">Tercatat di RT/RW</div>
            <div class="fs-3 fw-bold text-primary tabular-nums">{{ $summary['tercatat'] }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3">
            <div class="text-muted small mb-1">Menunggu Verifikasi</div>
            <div class="fs-3 fw-bold text-info tabular-nums">{{ $summary['menunggu'] }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="saas-card p-3">
            <div class="text-muted small mb-1">Belum Lapor Diri</div>
            <div class="fs-3 fw-bold text-warning tabular-nums">{{ $summary['belum'] }}</div>
        </div>
    </div>
</div>

<div class="saas-card overflow-hidden">
    <div class="px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-bold mb-0">Daftar Penghuni Nonpermanen (Permendagri No. 74 Tahun 2022)</h6>
            <div class="text-muted small">Verifikasi wajib lapor 1x24 jam, atur penempatan/check-out unit, dan ekspor PDF/CSV untuk RT/RW.</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('admin.penghuni.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                <input type="text" name="q" value="{{ $search ?? '' }}" class="form-control form-control-sm" style="width: 190px;" placeholder="Cari nama, NIK, unit...">
                <select name="status_lapor_rt" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Semua Status RT</option>
                    <option value="tercatat_rt" @selected($status === 'tercatat_rt')>Tercatat RT/RW</option>
                    <option value="menunggu_verifikasi" @selected($status === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                    <option value="belum_lapor" @selected($status === 'belum_lapor')>Belum Lapor</option>
                </select>
                <button type="submit" class="btn btn-light border btn-sm">Filter</button>
                @if ($status || ($search ?? ''))
                    <a href="{{ route('admin.penghuni.index') }}" class="btn btn-light border btn-sm text-muted">Reset</a>
                @endif
            </form>
            <a href="{{ route('admin.penghuni.csv', array_filter(['status_lapor_rt' => $status, 'q' => $search ?? ''])) }}" class="btn btn-outline-success btn-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
            </a>
            <a href="{{ route('admin.penghuni.pdf', array_filter(['status_lapor_rt' => $status, 'q' => $search ?? ''])) }}" class="btn btn-primary btn-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Cetak PDF
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-muted text-uppercase">
                <tr>
                    <th class="ps-4">Nama Penghuni</th>
                    <th>Unit</th>
                    <th>NIK / KTP</th>
                    <th>Asal Daerah</th>
                    <th>Masa Tinggal</th>
                    <th>Lapor RT/RW</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($penghunis as $p)
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold">{{ $p->name }}</div>
                            <div class="text-muted small">{{ $p->no_hp ?? $p->email }}</div>
                            @if ($p->status_penghuni)
                                <span class="badge bg-light text-dark border text-uppercase mt-1" style="font-size: 0.65rem;">{{ $p->status_penghuni }}</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if ($p->unit)
                                <span class="fw-medium">{{ $p->unit->nama_unit }}</span>
                            @else
                                <span class="text-muted small fst-italic">Belum ada unit</span>
                            @endif
                        </td>
                        <td class="small tabular-nums text-nowrap">
                            <div>{{ $p->nik ?? '-' }}</div>
                            @if ($p->foto_ktp_path)
                                <a href="{{ route('ktp.show', $p) }}" target="_blank" class="text-primary text-decoration-none small">
                                    <i class="bi bi-image me-1"></i>Lihat KTP
                                </a>
                            @endif
                        </td>
                        <td class="small">
                            <div>{{ $p->asal_daerah ?? '-' }}</div>
                            @if ($p->kontak_darurat)
                                <div class="text-muted" style="font-size: 0.72rem;">Darurat: {{ $p->kontak_darurat }}</div>
                            @endif
                        </td>
                        <td class="small text-nowrap">
                            <div>Masuk: {{ $p->tanggal_masuk?->format('d/m/Y') ?? '-' }}</div>
                            <div class="text-muted">s.d. {{ $p->estimasi_selesai?->format('d/m/Y') ?? '-' }}</div>
                        </td>
                        <td class="text-nowrap">
                            @if ($p->status_lapor_rt === 'tercatat_rt')
                                <span class="status-pill status-pill-success"><span class="dot"></span>Tercatat RT</span>
                            @elseif ($p->status_lapor_rt === 'menunggu_verifikasi')
                                <span class="status-pill status-pill-info"><span class="dot"></span>Verifikasi</span>
                            @else
                                <span class="status-pill status-pill-warning"><span class="dot"></span>Belum Lapor</span>
                                @if ($p->isOverdueLaporRt())
                                    <div class="text-danger fw-semibold mt-1" style="font-size: 0.7rem;">
                                        <i class="bi bi-clock-fill me-1"></i>&gt; 24 jam
                                    </div>
                                @endif
                            @endif
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            <div class="d-inline-flex align-items-center gap-1">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#unitModal{{ $p->id }}" title="Atur / Pindah Unit" aria-label="Atur unit {{ $p->name }}">
                                    <i class="bi bi-door-open"></i>
                                </button>
                                @if ($p->unit_id)
                                    <form action="{{ route('admin.penghuni.checkout', $p) }}" method="POST" class="d-inline checkout-form">
                                        @csrf
                                        @method('PATCH')
                                        <button type="button" class="btn btn-outline-warning btn-sm btn-checkout" data-name="{{ $p->name }}" data-unit="{{ $p->unit->nama_unit ?? '' }}" title="Check-out Penghuni" aria-label="Check-out {{ $p->name }}">
                                            <i class="bi bi-box-arrow-right"></i>
                                        </button>
                                    </form>
                                @endif
                                @if ($p->status_lapor_rt !== 'tercatat_rt')
                                    <form action="{{ route('admin.penghuni.verifikasi', $p) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-primary btn-sm" @disabled(empty($p->nik) || empty($p->asal_daerah)) title="Tandai Tercatat di RT/RW">
                                            <i class="bi bi-check2-circle me-1"></i>Tandai
                                        </button>
                                    </form>
                                @else
                                    <form action="{{ route('admin.penghuni.batal-verifikasi', $p) }}" method="POST" class="d-inline batal-verifikasi-form">
                                        @csrf
                                        @method('PATCH')
                                        <button type="button" class="btn btn-outline-secondary btn-sm btn-batal-verifikasi" data-name="{{ $p->name }}" title="Batalkan Verifikasi RT/RW" aria-label="Batalkan verifikasi {{ $p->name }}">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada data penghuni nonpermanen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Assign / Move Unit Modals (outside table) -->
@foreach ($penghunis as $p)
    <div class="modal fade" id="unitModal{{ $p->id }}" tabindex="-1" aria-labelledby="unitModalLabel{{ $p->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.penghuni.assign-unit', $p) }}" class="modal-content bg-white shadow">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="unitModalLabel{{ $p->id }}">{{ $p->unit_id ? 'Pindah Unit' : 'Penempatan Unit' }}: {{ $p->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 small text-muted">
                        Unit saat ini: <strong>{{ $p->unit->nama_unit ?? 'Belum ada unit' }}</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih Unit Kosong Tujuan <span class="text-danger">*</span></label>
                        <select name="unit_id" class="form-select" required>
                            <option value="">-- Pilih Unit Kosong --</option>
                            @foreach ($availableUnits as $au)
                                <option value="{{ $au->id }}">{{ $au->nama_unit }} ({{ ucfirst($au->tipe) }}) — Rp {{ number_format($au->nominal_iuran, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                        @if ($availableUnits->isEmpty())
                            <div class="form-text text-danger">Tidak ada unit kosong tersedia saat ini.</div>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal Efektif</label>
                        <input type="date" name="tanggal_masuk" class="form-control" value="{{ now()->toDateString() }}">
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold">Catatan (Opsional)</label>
                        <input type="text" name="catatan" class="form-control" placeholder="Contoh: Pindah ke lantai bawah">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold" @disabled($availableUnits->isEmpty())>Simpan Penempatan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.btn-batal-verifikasi').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = this.closest('.batal-verifikasi-form');
            const name = this.dataset.name;
            Swal.fire({
                title: `Batalkan verifikasi ${name}?`,
                text: 'Status akan dikembalikan ke Menunggu Verifikasi.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Kembali'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('.btn-checkout').forEach(btn => {
        btn.addEventListener('click', function () {
            const form = this.closest('.checkout-form');
            const name = this.dataset.name;
            const unit = this.dataset.unit;
            Swal.fire({
                title: `Check-out ${name}?`,
                text: `Penghuni akan dilepas dari ${unit} dan status unit akan kembali menjadi kosong.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d97706',
                confirmButtonText: 'Ya, Check-out',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
