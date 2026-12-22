@extends('layouts.dashboard')

@section('title', 'Penduduk Nonpermanen')
@section('page_title', 'Pendataan Penduduk Nonpermanen (RT/RW)')

@section('content')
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
            <div class="text-muted small">Verifikasi data wajib lapor 1x24 jam dan cetak rekap resmi untuk laporan RT/RW.</div>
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
            <a href="{{ route('admin.penghuni.pdf', array_filter(['status_lapor_rt' => $status, 'q' => $search ?? ''])) }}" class="btn btn-primary btn-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Cetak Rekap RT/RW (PDF)
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-muted text-uppercase">
                <tr>
                    <th class="ps-4">Nama Penghuni</th>
                    <th>Unit</th>
                    <th>NIK</th>
                    <th>Asal Daerah</th>
                    <th>Status</th>
                    <th>Kontak Darurat</th>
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
                        </td>
                        <td class="text-nowrap">{{ $p->unit->nama_unit ?? '-' }}</td>
                        <td class="small tabular-nums text-nowrap">{{ $p->nik ?? '-' }}</td>
                        <td class="small">{{ $p->asal_daerah ?? '-' }}</td>
                        <td>
                            @if ($p->status_penghuni)
                                <span class="badge bg-light text-dark border text-uppercase">{{ $p->status_penghuni }}</span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="small">{{ $p->kontak_darurat ?? '-' }}</td>
                        <td class="text-nowrap">
                            @if ($p->status_lapor_rt === 'tercatat_rt')
                                <span class="status-pill status-pill-success"><span class="dot"></span>Tercatat RT</span>
                            @elseif ($p->status_lapor_rt === 'menunggu_verifikasi')
                                <span class="status-pill status-pill-info"><span class="dot"></span>Verifikasi</span>
                            @else
                                <span class="status-pill status-pill-warning"><span class="dot"></span>Belum Lapor</span>
                            @endif
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            @if ($p->status_lapor_rt !== 'tercatat_rt')
                                <form action="{{ route('admin.penghuni.verifikasi', $p) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-primary btn-sm" @disabled(empty($p->nik) || empty($p->asal_daerah))>
                                        <i class="bi bi-check2-circle me-1"></i>Tandai Tercatat
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small me-2"><i class="bi bi-shield-check text-primary me-1"></i>Terverifikasi</span>
                                <form action="{{ route('admin.penghuni.batal-verifikasi', $p) }}" method="POST" class="d-inline batal-verifikasi-form">
                                    @csrf
                                    @method('PATCH')
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-batal-verifikasi" data-name="{{ $p->name }}" title="Batalkan Verifikasi RT/RW" aria-label="Batalkan verifikasi {{ $p->name }}">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data penghuni nonpermanen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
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
</script>
@endpush
