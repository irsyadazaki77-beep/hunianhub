@extends('layouts.dashboard')

@section('title', 'Penduduk Nonpermanen')
@section('page_title', 'Pendataan Penduduk Nonpermanen (RT/RW)')

@section('content')
@php
    $formatWaUrl = function (?string $phone): ?string {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return 'https://wa.me/'.$digits;
    };

    $maskNik = function (?string $nik): string {
        if (! $nik) {
            return '-';
        }
        $len = strlen($nik);
        if ($len <= 8) {
            return $nik;
        }

        return substr($nik, 0, 6).str_repeat('*', $len - 10 > 0 ? $len - 10 : 4).substr($nik, -4);
    };
@endphp

<div style="padding-bottom: 76px;">
@if (($overdueCount ?? 0) > 0)
    <div class="alert alert-warning border-warning-subtle d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="alert">
        <div class="d-flex align-items-center gap-2 small">
            <i class="bi bi-exclamation-triangle-fill fs-5 flex-shrink-0"></i>
            <span>
                <strong>{{ $overdueCount }} penghuni</strong> melewati batas waktu wajib lapor <strong>1x24 jam</strong> (status <em>Belum Lapor</em>). Mohon segera tindak lanjuti.
            </span>
        </div>
        <a href="{{ route('admin.penghuni.index', ['status_lapor_rt' => 'belum_lapor']) }}" class="btn btn-warning btn-sm fw-semibold">
            Lihat Belum Lapor
        </a>
    </div>
@endif

@if (($summary['menunggu'] ?? 0) > 0 && $status !== 'menunggu_verifikasi')
    <div class="alert alert-info border-info-subtle d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="alert">
        <div class="d-flex align-items-center gap-2 small">
            <i class="bi bi-person-check-fill fs-5 flex-shrink-0"></i>
            <span>
                <strong>{{ $summary['menunggu'] }} penghuni</strong> sudah melengkapi data dan <strong>menunggu verifikasi</strong> RT/RW.
            </span>
        </div>
        <a href="{{ route('admin.penghuni.index', ['status_lapor_rt' => 'menunggu_verifikasi']) }}" class="btn btn-outline-primary btn-sm fw-semibold bg-white">
            Tinjau Antrean
        </a>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.penghuni.index') }}" class="text-decoration-none text-reset">
            <div class="saas-card p-3 h-100 {{ $status === '' ? 'border-dark' : '' }}">
                <div class="text-muted small mb-1">Total Penghuni</div>
                <div class="fs-3 fw-bold tabular-nums">{{ $summary['total'] }}</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.penghuni.index', ['status_lapor_rt' => 'tercatat_rt']) }}" class="text-decoration-none text-reset">
            <div class="saas-card p-3 h-100 {{ $status === 'tercatat_rt' ? 'border-primary' : '' }}">
                <div class="text-muted small mb-1">Tercatat di RT/RW</div>
                <div class="fs-3 fw-bold text-primary tabular-nums">{{ $summary['tercatat'] }}</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.penghuni.index', ['status_lapor_rt' => 'menunggu_verifikasi']) }}" class="text-decoration-none text-reset">
            <div class="saas-card p-3 h-100 {{ $status === 'menunggu_verifikasi' ? 'border-info' : '' }}">
                <div class="text-muted small mb-1">Menunggu Verifikasi</div>
                <div class="fs-3 fw-bold text-status-info tabular-nums">{{ $summary['menunggu'] }}</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('admin.penghuni.index', ['status_lapor_rt' => 'belum_lapor']) }}" class="text-decoration-none text-reset">
            <div class="saas-card p-3 h-100 {{ $status === 'belum_lapor' ? 'border-warning' : '' }}">
                <div class="text-muted small mb-1">Belum Lapor Diri</div>
                <div class="fs-3 fw-bold text-status-warning tabular-nums">{{ $summary['belum'] }}</div>
            </div>
        </a>
    </div>
</div>

<div class="saas-card overflow-hidden">
    <div class="px-4 py-3 border-bottom">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h6 class="fw-bold mb-0">Daftar Penghuni Nonpermanen (Permendagri No. 74 Tahun 2022)</h6>
                <div class="text-muted small">NIK disamarkan di tabel demi privasi; klik <strong>Detail</strong> untuk melihat NIK penuh, kontak darurat, dan cetak bukti lapor.</div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form method="GET" action="{{ route('admin.penghuni.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    <input type="text" name="q" value="{{ $search ?? '' }}" class="form-control form-control-sm" style="width: 185px;" placeholder="Cari nama, NIK, unit...">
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

                <div class="dropdown">
                    <button class="btn btn-outline-dark btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-download me-1"></i>Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <a class="dropdown-item small" href="{{ route('admin.penghuni.pdf', array_filter(['status_lapor_rt' => $status, 'q' => $search ?? ''])) }}">
                                <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Rekap PDF (.pdf)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small" href="{{ route('admin.penghuni.excel', array_filter(['status_lapor_rt' => $status, 'q' => $search ?? ''])) }}">
                                <i class="bi bi-file-earmark-excel text-success me-2"></i>Rekap Excel (.xlsx)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item small" href="{{ route('admin.penghuni.csv', array_filter(['status_lapor_rt' => $status, 'q' => $search ?? ''])) }}">
                                <i class="bi bi-filetype-csv text-secondary me-2"></i>Rekap CSV (.csv)
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-muted text-uppercase">
                <tr>
                    <th class="ps-4">Penghuni</th>
                    <th>Unit &amp; Hunian</th>
                    <th>NIK &amp; Asal Daerah</th>
                    <th>Lapor RT/RW</th>
                    <th class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($penghunis as $p)
                    @php $waUrl = $formatWaUrl($p->no_hp); @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold">{{ $p->name }}</div>
                            <div class="small text-muted d-flex flex-wrap align-items-center gap-1">
                                @if ($waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="text-success text-decoration-none" title="Hubungi via WhatsApp">
                                        <i class="bi bi-whatsapp me-1"></i>{{ $p->no_hp }}
                                    </a>
                                @else
                                    <span>{{ $p->email }}</span>
                                @endif
                                @if ($p->status_penghuni)
                                    <span class="badge bg-light text-dark border text-uppercase" style="font-size: 0.62rem;">{{ $p->status_penghuni }}</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if ($p->unit)
                                <div class="fw-medium small">{{ $p->unit->nama_unit }}</div>
                            @else
                                <div class="text-muted small fst-italic">Belum ada unit</div>
                            @endif
                            <div class="text-muted" style="font-size: 0.72rem;">
                                Masuk {{ $p->tanggal_masuk?->format('d/m/Y') ?? '-' }}
                                @if ($p->estimasi_selesai)
                                    · s.d. {{ $p->estimasi_selesai->format('d/m/Y') }}
                                @endif
                            </div>
                        </td>
                        <td class="small">
                            <div class="tabular-nums fw-medium" title="NIK disamarkan di daftar utama">{{ $maskNik($p->nik) }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                {{ $p->asal_daerah ?? 'Asal belum diisi' }}
                                @if ($p->foto_ktp_path)
                                    · <a href="{{ route('ktp.show', $p) }}" target="_blank" class="text-primary text-decoration-none">
                                        <i class="bi bi-image"></i> KTP
                                    </a>
                                @endif
                            </div>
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
                                <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal{{ $p->id }}" title="Detail Lengkap & Kontak Darurat" aria-label="Detail {{ $p->name }}">
                                    <i class="bi bi-eye"></i>
                                </button>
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
                                    <a href="{{ route('admin.penghuni.surat-lapor', $p) }}" class="btn btn-outline-success btn-sm" title="Cetak Surat Bukti Lapor Diri RT/RW (PDF)" aria-label="Cetak bukti lapor {{ $p->name }}">
                                        <i class="bi bi-printer"></i>
                                    </a>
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
                        <td colspan="5" class="text-center text-muted py-4">Belum ada data penghuni nonpermanen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>

<!-- Detail & Assign/Move Unit Modals (outside table) -->
@foreach ($penghunis as $p)
    @php
        $waUrl = $formatWaUrl($p->no_hp);
        $daruratWaUrl = $formatWaUrl($p->kontak_darurat);
    @endphp
    <div class="modal fade" id="detailModal{{ $p->id }}" tabindex="-1" aria-labelledby="detailModalLabel{{ $p->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-white shadow">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="detailModalLabel{{ $p->id }}">{{ $p->name }}</h5>
                        <div class="small text-muted">{{ $p->email }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body small">
                    <dl class="row mb-0 g-2">
                        <dt class="col-5 text-muted">NIK Lengkap</dt>
                        <dd class="col-7 fw-semibold tabular-nums mb-1">{{ $p->nik ?? '-' }}</dd>

                        <dt class="col-5 text-muted">Asal Daerah</dt>
                        <dd class="col-7 mb-1">{{ $p->asal_daerah ?? '-' }}</dd>

                        <dt class="col-5 text-muted">Status Penghuni</dt>
                        <dd class="col-7 mb-1 text-capitalize">{{ $p->status_penghuni ?? '-' }}</dd>

                        <dt class="col-5 text-muted">No. HP / WhatsApp</dt>
                        <dd class="col-7 mb-1">
                            @if ($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="text-success fw-medium text-decoration-none">
                                    <i class="bi bi-whatsapp me-1"></i>{{ $p->no_hp }}
                                </a>
                            @else
                                -
                            @endif
                        </dd>

                        <dt class="col-5 text-muted">Kontak Darurat</dt>
                        <dd class="col-7 mb-1">
                            @if ($daruratWaUrl)
                                <a href="{{ $daruratWaUrl }}" target="_blank" rel="noopener" class="text-danger fw-medium text-decoration-none">
                                    <i class="bi bi-whatsapp me-1"></i>{{ $p->kontak_darurat }}
                                </a>
                            @else
                                {{ $p->kontak_darurat ?? '-' }}
                            @endif
                        </dd>

                        <dt class="col-5 text-muted">Unit Saat Ini</dt>
                        <dd class="col-7 mb-1">{{ $p->unit->nama_unit ?? 'Belum ada unit' }}</dd>

                        <dt class="col-5 text-muted">Masa Tinggal</dt>
                        <dd class="col-7 mb-1">
                            Masuk: {{ $p->tanggal_masuk?->format('d/m/Y') ?? '-' }}<br>
                            Estimasi s.d.: {{ $p->estimasi_selesai?->format('d/m/Y') ?? '-' }}
                        </dd>

                        <dt class="col-5 text-muted">Foto KTP (Privat)</dt>
                        <dd class="col-7 mb-1">
                            @if ($p->foto_ktp_path)
                                <a href="{{ route('ktp.show', $p) }}" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">
                                    <i class="bi bi-image me-1"></i>Buka Foto KTP
                                </a>
                            @else
                                <span class="text-muted fst-italic">Belum diunggah</span>
                            @endif
                        </dd>
                    </dl>
                </div>
                <div class="modal-footer bg-light">
                    @if ($p->status_lapor_rt === 'tercatat_rt')
                        <a href="{{ route('admin.penghuni.surat-lapor', $p) }}" class="btn btn-success btn-sm me-auto">
                            <i class="bi bi-printer me-1"></i>Cetak Bukti Lapor (PDF)
                        </a>
                    @endif
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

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
