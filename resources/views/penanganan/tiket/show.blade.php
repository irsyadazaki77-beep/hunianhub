@extends('penanganan.layouts.app')

@section('title', 'Tracking Tiket: ' . $tiket->judul)

@push('styles')
<style>
    .tracking-stepper {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        position: relative;
    }

    .tracking-step {
        flex: 1;
        text-align: center;
        position: relative;
        z-index: 1;
    }

    .tracking-step:not(:last-child)::after {
        content: '';
        position: absolute;
        top: 22px;
        left: 50%;
        width: 100%;
        height: 4px;
        background-color: #dee2e6;
        z-index: -1;
    }

    .tracking-step.step-completed:not(:last-child)::after,
    .tracking-step.step-completed-success:not(:last-child)::after {
        background-color: #111111;
    }

    .tracking-step-circle {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
        background-color: #f1f1ec;
        color: #6b6b66;
        border: 3px solid #fff;
        box-shadow: 0 0 0 2px #e6e6e2;
    }

    .tracking-step.step-active .tracking-step-circle,
    .tracking-step.step-success .tracking-step-circle {
        background-color: #b8f35b;
        color: #111111;
        box-shadow: 0 0 0 2px #111111;
    }
</style>
@endpush

@section('content')
@php
    $statusMap = ['pending' => 0, 'proses' => 1, 'selesai' => 2];
    $currentStep = $statusMap[$tiket->status] ?? 0;

    $riwayatProses = $tiket->riwayatPenanganans->where('status_update', 'proses')->sortBy('created_at')->first();
    $riwayatSelesai = $tiket->riwayatPenanganans->where('status_update', 'selesai')->sortBy('created_at')->first();

    $steps = [
        [
            'label' => 'Dilaporkan / Pending',
            'icon' => 'bi-flag',
            'waktu' => $tiket->created_at?->format('d M Y, H:i') ?? '-',
        ],
        [
            'label' => 'Sedang Diproses',
            'icon' => 'bi-gear',
            'waktu' => $riwayatProses?->created_at?->format('d M Y, H:i') ?? '-',
        ],
        [
            'label' => 'Selesai',
            'icon' => 'bi-check2-circle',
            'waktu' => $riwayatSelesai?->created_at?->format('d M Y, H:i') ?? '-',
        ],
    ];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('penanganan.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
    </a>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('penanganan.tiket.export-pdf', $tiket) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
        </a>
        @if (auth()->user()->role === 'admin')
            <a href="{{ route('penanganan.riwayat.create', ['tiket_id' => $tiket->id]) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Tambah Riwayat via Form CRUD
            </a>
        @endif
    </div>
</div>

{{-- Progress Penanganan Stepper --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-signpost-split text-primary me-2"></i>Progress Penanganan
        </h6>
        <span class="small text-muted">Tahap {{ $currentStep + 1 }} dari 3</span>
    </div>
    <div class="card-body py-4">
        <div class="tracking-stepper">
            @foreach ($steps as $idx => $step)
                @php
                    $isActive = $idx <= $currentStep;
                    $isFinalSuccess = $currentStep === 2;
                    $stepClasses = [];
                    if ($isActive) {
                        $stepClasses[] = $isFinalSuccess ? 'step-success' : 'step-active';
                    }
                    if ($idx < $currentStep) {
                        $stepClasses[] = $isFinalSuccess ? 'step-completed-success' : 'step-completed';
                    }
                @endphp
                <div class="tracking-step {{ implode(' ', $stepClasses) }}">
                    <div class="tracking-step-circle">
                        <i class="bi {{ $step['icon'] }}"></i>
                    </div>
                    <div class="fw-semibold small {{ $isActive ? 'text-dark' : 'text-muted' }}">
                        {{ $idx + 1 }}. {{ $step['label'] }}
                    </div>
                    <div class="small text-muted mt-1">{{ $step['waktu'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
    {{-- Detail Tiket --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Detail Tiket #{{ $tiket->id }}</h5>
                @if ($tiket->status === 'pending')
                    <span class="status-pill status-pill-warning"><span class="dot"></span>Pending</span>
                @elseif ($tiket->status === 'proses')
                    <span class="status-pill status-pill-info"><span class="dot"></span>Diproses</span>
                @else
                    <span class="status-pill status-pill-success"><span class="dot"></span>Selesai</span>
                @endif
            </div>
            <div class="card-body">
                <h5 class="fw-bold">{{ $tiket->judul }}</h5>
                <div class="mb-3 d-flex flex-wrap gap-2">
                    <span class="badge bg-secondary-subtle text-secondary-emphasis text-uppercase">{{ $tiket->kategori }}</span>
                    <span class="badge bg-light text-dark border"><i class="bi bi-door-open me-1"></i>{{ $tiket->unit?->nama_unit ?? '-' }}</span>
                </div>

                <p class="text-secondary">{{ $tiket->deskripsi }}</p>

                <dl class="row small mb-0">
                    <dt class="col-sm-4 text-muted">Pelapor</dt>
                    <dd class="col-sm-8">{{ $tiket->user?->name ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">No. HP</dt>
                    <dd class="col-sm-8">{{ $tiket->user?->no_hp ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Dilaporkan</dt>
                    <dd class="col-sm-8">{{ $tiket->created_at?->format('d M Y, H:i') }}</dd>

                    <dt class="col-sm-4 text-muted">Update Terakhir</dt>
                    <dd class="col-sm-8">{{ $tiket->updated_at?->format('d M Y, H:i') }}</dd>
                </dl>

                @if ($tiket->foto_bukti)
                    <hr>
                    <div class="small fw-semibold mb-2">Foto Bukti Laporan:</div>
                    <img src="{{ route('tickets.photo', $tiket) }}" alt="Foto bukti"
                         class="img-fluid rounded border mb-2" style="cursor: zoom-in;"
                         data-lightbox-src="{{ route('tickets.photo', $tiket) }}"
                         data-lightbox-title="Foto Bukti Laporan — {{ $tiket->judul }}">
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-primary"
                                data-lightbox-src="{{ route('tickets.photo', $tiket) }}"
                                data-lightbox-title="Foto Bukti Laporan — {{ $tiket->judul }}">
                            <i class="bi bi-zoom-in me-1"></i> Lihat Ukuran Penuh
                        </button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Form Update Status Khusus Admin --}}
        @if (auth()->user()->role === 'admin')
            <div class="card border-0 shadow-sm border-top border-4 border-primary">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-arrow-repeat text-primary me-2"></i>Update Status Penanganan</h6>
                </div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger small">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('penanganan.tiket.status', $tiket) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="status" class="form-label fw-semibold">Status Baru</label>
                            <select name="status" id="status" class="form-select" required>
                                <option value="pending" @selected(old('status', $tiket->status) === 'pending')>Pending (Menunggu)</option>
                                <option value="proses" @selected(old('status', $tiket->status) === 'proses')>Proses (Sedang Ditangani)</option>
                                <option value="selesai" @selected(old('status', $tiket->status) === 'selesai')>Selesai (Tuntas)</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="catatan" class="form-label fw-semibold">Catatan Penanganan</label>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <button type="button" class="btn btn-light border btn-sm py-0 px-2 small"
                                        data-quick-note="Laporan diterima, teknisi sedang dijadwalkan untuk pengecekan lokasi."
                                        data-quick-status="proses">
                                    + Teknisi dijadwalkan
                                </button>
                                <button type="button" class="btn btn-light border btn-sm py-0 px-2 small"
                                        data-quick-note="Sedang dalam pengecekan dan menunggu ketersediaan sparepart."
                                        data-quick-status="proses">
                                    + Menunggu sparepart
                                </button>
                                <button type="button" class="btn btn-light border btn-sm py-0 px-2 small"
                                        data-quick-note="Perbaikan telah selesai dilakukan dan fasilitas sudah diuji coba normal."
                                        data-quick-status="selesai">
                                    + Selesai &amp; diuji
                                </button>
                                <button type="button" class="btn btn-light border btn-sm py-0 px-2 small"
                                        data-quick-note="Laporan sedang menunggu antrean penanganan dari pengelola."
                                        data-quick-status="pending">
                                    + Antrean pending
                                </button>
                            </div>
                            <textarea name="catatan" id="catatan" rows="3" class="form-control" placeholder="Tuliskan tindakan yang dilakukan atau perkembangan penanganan..." required>{{ old('catatan') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label for="foto_hasil" class="form-label fw-semibold">Foto Hasil (Opsional)</label>
                            <input type="file" name="foto_hasil" id="foto_hasil" class="form-control" accept="image/*">
                            <div class="form-text">Format JPG/PNG/WEBP, maksimal 2 MB.</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Status &amp; Catat Riwayat
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    {{-- Timeline Riwayat Penanganan --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bi bi-list-check text-primary me-2"></i>Riwayat Penanganan</h5>
                <span class="badge bg-light text-dark border">{{ $tiket->riwayatPenanganans->count() }} catatan</span>
            </div>
            <div class="card-body">
                @forelse ($tiket->riwayatPenanganans as $riwayat)
                    <div class="ps-3 pb-3 mb-3 {{ $riwayat->status_update === 'selesai' ? 'timeline-item-success' : ($riwayat->status_update === 'proses' ? 'timeline-item-info' : 'timeline-item-warning') }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                @if ($riwayat->status_update === 'pending')
                                    <span class="status-pill status-pill-warning"><span class="dot"></span>Pending</span>
                                @elseif ($riwayat->status_update === 'proses')
                                    <span class="status-pill status-pill-info"><span class="dot"></span>Diproses</span>
                                @else
                                    <span class="status-pill status-pill-success"><span class="dot"></span>Selesai</span>
                                @endif
                                <span class="small text-muted ms-2">oleh <strong>{{ $riwayat->admin?->name ?? 'Admin' }}</strong></span>
                            </div>
                            <span class="small text-muted">{{ $riwayat->created_at?->format('d M Y, H:i') }}</span>
                        </div>

                        <p class="mt-2 mb-2">{{ $riwayat->catatan }}</p>

                        @if ($riwayat->foto_hasil)
                            <div class="mb-2">
                                <img src="{{ asset('storage/' . $riwayat->foto_hasil) }}" alt="Foto hasil penanganan"
                                     class="img-thumbnail d-block mb-2" style="max-height: 220px; cursor: zoom-in;"
                                     data-lightbox-src="{{ asset('storage/' . $riwayat->foto_hasil) }}"
                                     data-lightbox-title="Foto Hasil Penanganan — {{ $riwayat->admin?->name ?? 'Admin' }}">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                        data-lightbox-src="{{ asset('storage/' . $riwayat->foto_hasil) }}"
                                        data-lightbox-title="Foto Hasil Penanganan — {{ $riwayat->admin?->name ?? 'Admin' }}">
                                    <i class="bi bi-zoom-in me-1"></i> Lihat Ukuran Penuh
                                </button>
                            </div>
                        @endif

                        @if (auth()->user()->role === 'admin')
                            <div class="d-flex gap-2 mt-2">
                                <a href="{{ route('penanganan.riwayat.edit', $riwayat) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-pencil me-1"></i>Edit
                                </a>
                                <form action="{{ route('penanganan.riwayat.destroy', $riwayat) }}" method="POST" class="form-confirm" data-title="Hapus Riwayat?" data-text="Catatan ini akan dihapus permanen." data-confirm-text="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash me-1"></i>Hapus
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        Belum ada riwayat penanganan untuk tiket ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@include('penanganan.partials.photo_lightbox')
@endsection
