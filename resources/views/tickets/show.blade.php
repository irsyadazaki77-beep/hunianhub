<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Laporan | HunianHub</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f4f6f9;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .navbar {
            min-height: 65px;
        }

        .detail-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
        }

        .page-title {
            font-weight: 700;
        }

        .info-label {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .info-value {
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .status-badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-proses {
            background-color: #dbeafe;
            color: #1d4ed8;
        }

        .status-selesai {
            background-color: #dcfce7;
            color: #166534;
        }

        .status-unknown {
            background-color: #e2e8f0;
            color: #475569;
        }

        .description-box {
            background-color: #f8fafc;
            border-radius: 10px;
            padding: 20px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            line-height: 1.8;
        }

        .photo-container {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
        }

        .photo-preview {
            max-width: 100%;
            max-height: 450px;
            object-fit: contain;
            border-radius: 10px;
        }

        .timeline {
            position: relative;
            border-left: 2px solid #e2e8f0;
            margin-left: 10px;
            padding-left: 25px;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 25px;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
        }

        .timeline-dot {
            position: absolute;
            left: -33px;
            top: 5px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background-color: #0d6efd;
            border: 3px solid white;
            box-shadow: 0 0 0 2px #0d6efd;
        }

        .timeline-content {
            background-color: #f8fafc;
            border-radius: 10px;
            padding: 16px;
            overflow-wrap: anywhere;
        }

        .timeline-note {
            white-space: pre-wrap;
        }

        .btn {
            border-radius: 8px;
        }
    </style>
</head>

<body>

@php
    $statusClasses = [
        'pending' => 'status-pending',
        'proses' => 'status-proses',
        'selesai' => 'status-selesai',
    ];

    $statusLabels = [
        'pending' => 'Menunggu Penanganan',
        'proses' => 'Sedang Diproses',
        'selesai' => 'Selesai',
    ];

    $categoryLabels = [
        'air' => 'Air',
        'listrik' => 'Listrik',
        'wifi' => 'WiFi',
        'kebersihan' => 'Kebersihan',
        'lainnya' => 'Lainnya',
    ];

    $canModify =
        auth()->user()->role === 'penghuni'
        && (int) auth()->id() === (int) $ticket->user_id
        && $ticket->status === 'pending';
@endphp

<!-- Navbar -->
<nav class="navbar navbar-dark bg-primary">

    <div class="container">

        <a class="navbar-brand fw-bold"
           href="{{ route('tickets.index') }}">

            <i class="bi bi-buildings me-2"></i>
            HunianHub

        </a>

        <div class="text-white">

            <i class="bi bi-person-circle me-1"></i>
            {{ auth()->user()->name }}

        </div>

    </div>

</nav>

<main class="container py-5">

    <!-- Navigasi kembali -->
    <a href="{{ route('tickets.index') }}"
       class="text-decoration-none d-inline-block mb-4">

        <i class="bi bi-arrow-left me-1"></i>
        Kembali ke Daftar Laporan

    </a>

    <!-- Header halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h2 class="page-title mb-2">
                Detail Laporan
            </h2>

            <p class="text-muted mb-0">
                Informasi dan perkembangan penanganan laporan hunian.
            </p>

        </div>

        <span class="status-badge
            {{ $statusClasses[$ticket->status] ?? 'status-unknown' }}">

            <i class="bi bi-circle-fill me-1"></i>

            {{ $statusLabels[$ticket->status] ?? ucfirst($ticket->status) }}

        </span>

    </div>

    <!-- Pesan berhasil -->
    @if (session('success'))

        <div class="alert alert-success alert-dismissible fade show">

            <i class="bi bi-check-circle me-2"></i>

            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Tutup">
            </button>

        </div>

    @endif

    <!-- Pesan gagal -->
    @if (session('error'))

        <div class="alert alert-danger">

            {{ session('error') }}

        </div>

    @endif

    <div class="row g-4">

        <!-- Kolom utama -->
        <div class="col-lg-8">

            <!-- Detail laporan -->
            <div class="card detail-card mb-4">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between
                                align-items-center mb-4">

                        <h5 class="fw-bold mb-0">

                            <i class="bi bi-file-earmark-text
                                      text-primary me-2"></i>

                            Informasi Laporan

                        </h5>

                        <span class="text-muted">

                            #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}

                        </span>

                    </div>

                    <!-- Judul -->
                    <div class="mb-4">

                        <div class="info-label">
                            Judul Laporan
                        </div>

                        <h4 class="fw-bold">

                            {{ $ticket->judul }}

                        </h4>

                    </div>

                    <div class="row g-4 mb-4">

                        <!-- Kategori -->
                        <div class="col-md-6">

                            <div class="info-label">
                                Kategori
                            </div>

                            <div class="info-value">

                                {{ $categoryLabels[$ticket->kategori]
                                    ?? ucfirst($ticket->kategori) }}

                            </div>

                        </div>

                        <!-- Tanggal laporan -->
                        <div class="col-md-6">

                            <div class="info-label">
                                Tanggal Laporan
                            </div>

                            <div class="info-value">

                                {{ $ticket->created_at?->format('d/m/Y H:i') ?? '-' }}

                            </div>

                        </div>

                    </div>

                    <!-- Deskripsi -->
                    <div class="mb-4">

                        <div class="info-label fw-semibold">
                            Deskripsi Permasalahan
                        </div>

                        <div class="description-box">{{ $ticket->deskripsi }}</div>

                    </div>

                    <!-- Foto bukti -->
                    <div>

                        <div class="info-label fw-semibold mb-3">
                            Foto Bukti
                        </div>

                        @if ($ticket->foto_bukti)

                            <div class="photo-container">

                                <a href="{{ route('tickets.photo', $ticket) }}"
                                   target="_blank"
                                   rel="noopener noreferrer">

                                    <img
                                        src="{{ route('tickets.photo', $ticket) }}"
                                        alt="Foto bukti laporan"
                                        class="photo-preview"
                                        loading="lazy"
                                    >

                                </a>

                                <p class="text-muted small mt-3 mb-0">

                                    Klik foto untuk melihat ukuran penuh.

                                </p>

                            </div>

                        @else

                            <div class="photo-container py-5">

                                <i class="bi bi-image
                                          fs-1 text-secondary"></i>

                                <p class="text-muted mt-2 mb-0">

                                    Tidak ada foto bukti yang dilampirkan.

                                </p>

                            </div>

                        @endif

                    </div>

                </div>

            </div>

            <!-- Riwayat penanganan -->
            <div class="card detail-card">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-clock-history
                                  text-primary me-2"></i>

                        Riwayat Penanganan

                    </h5>

                    @php
                        $riwayatPenanganan =
                            $ticket->riwayatPenanganans
                                   ->sortBy('created_at');
                    @endphp

                    <div class="timeline">

                        <!-- Riwayat awal -->
                        <div class="timeline-item">

                            <span class="timeline-dot"></span>

                            <div class="timeline-content">

                                <h6 class="fw-bold mb-2">
                                    Laporan Dibuat
                                </h6>

                                <small class="text-muted">

                                    <i class="bi bi-calendar3 me-1"></i>

                                    {{ $ticket->created_at?->format('d/m/Y H:i') ?? '-' }}

                                </small>

                                <p class="mt-2 mb-0">

                                    Laporan berhasil diajukan oleh penghuni.

                                </p>

                            </div>

                        </div>

                        <!-- Riwayat dari admin -->
                        @forelse ($riwayatPenanganan as $riwayat)

                            <div class="timeline-item">

                                <span class="timeline-dot"></span>

                                <div class="timeline-content">

                                    <div class="d-flex flex-wrap
                                                align-items-center
                                                justify-content-between
                                                gap-2 mb-2">

                                        <h6 class="fw-bold mb-0">

                                            Pembaruan Penanganan

                                        </h6>

                                        <span class="status-badge
                                            {{ $statusClasses[$riwayat->status_update]
                                                ?? 'status-unknown' }}">

                                            {{ $statusLabels[$riwayat->status_update]
                                                ?? ucfirst($riwayat->status_update) }}

                                        </span>

                                    </div>

                                    <small class="text-muted">

                                        <i class="bi bi-person me-1"></i>

                                        {{ $riwayat->admin?->name ?? 'Admin' }}

                                        <span class="mx-1">|</span>

                                        <i class="bi bi-calendar3 me-1"></i>

                                        {{ $riwayat->created_at?->format('d/m/Y H:i') ?? '-' }}

                                    </small>

                                    @if ($riwayat->catatan)

                                        <p class="timeline-note mt-3 mb-0">{{ $riwayat->catatan }}</p>

                                    @else

                                        <p class="text-muted mt-3 mb-0">

                                            Tidak ada catatan tambahan.

                                        </p>

                                    @endif

                                    @if ($riwayat->foto_hasil)

                                        <div class="mt-3">

                                            <small class="text-muted">

                                                <i class="bi bi-image me-1"></i>

                                                Foto hasil penanganan tersedia.

                                            </small>

                                        </div>

                                    @endif

                                </div>

                            </div>

                        @empty

                            <p class="text-muted small mb-0">

                                Belum ada pembaruan penanganan dari admin.

                            </p>

                        @endforelse

                    </div>

                </div>

            </div>

        </div>

        <!-- Kolom informasi tambahan -->
        <div class="col-lg-4">

            <!-- Informasi pelapor -->
            <div class="card detail-card mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-person-circle
                                  text-primary me-2"></i>

                        Informasi Pelapor

                    </h5>

                    <div class="mb-3">

                        <div class="info-label">
                            Nama Penghuni
                        </div>

                        <div class="info-value">

                            {{ $ticket->user?->name ?? '-' }}

                        </div>

                    </div>

                    <div class="mb-3">

                        <div class="info-label">
                            Email
                        </div>

                        <div class="info-value">

                            {{ $ticket->user?->email ?? '-' }}

                        </div>

                    </div>

                    <div class="mb-3">

                        <div class="info-label">
                            Nomor HP
                        </div>

                        <div class="info-value">

                            {{ $ticket->user?->no_hp ?? '-' }}

                        </div>

                    </div>

                    <hr>

                    <div class="mb-3">

                        <div class="info-label">
                            Unit Hunian
                        </div>

                        <div class="info-value">

                            {{ $ticket->unit?->nama_unit ?? '-' }}

                        </div>

                    </div>

                    <div>

                        <div class="info-label">
                            Tipe Unit
                        </div>

                        <div class="info-value">

                            {{ $ticket->unit?->tipe ?? '-' }}

                        </div>

                    </div>

                </div>

            </div>

            <!-- Informasi status -->
            <div class="card detail-card mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-info-circle
                                  text-primary me-2"></i>

                        Status Laporan

                    </h5>

                    @if ($ticket->status === 'pending')

                        <div class="alert alert-warning mb-3">

                            <i class="bi bi-hourglass-split me-1"></i>

                            Menunggu Penanganan

                        </div>

                        <p class="text-muted small">

                            Laporan telah diterima dan sedang
                            menunggu penanganan oleh admin.

                        </p>

                    @elseif ($ticket->status === 'proses')

                        <div class="alert alert-primary mb-3">

                            <i class="bi bi-tools me-1"></i>

                            Sedang Diproses

                        </div>

                        <p class="text-muted small">

                            Permasalahan sedang ditangani oleh
                            pihak pengelola hunian.

                        </p>

                    @elseif ($ticket->status === 'selesai')

                        <div class="alert alert-success mb-3">

                            <i class="bi bi-check-circle me-1"></i>

                            Selesai

                        </div>

                        <p class="text-muted small">

                            Penanganan laporan telah diselesaikan
                            oleh pihak pengelola hunian.

                        </p>

                    @else

                        <p class="text-muted">
                            Status laporan belum diketahui.
                        </p>

                    @endif

                    <hr>

                    <div class="info-label">
                        Terakhir Diperbarui
                    </div>

                    <div class="info-value">

                        {{ $ticket->updated_at?->format('d/m/Y H:i') ?? '-' }}

                    </div>

                </div>

            </div>

            <!-- Aksi khusus pemilik laporan pending -->
            @if ($canModify)

                <div class="card detail-card">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">
                            Aksi Laporan
                        </h5>

                        <p class="text-muted small">

                            Anda dapat mengubah atau menghapus
                            laporan selama belum diproses oleh admin.

                        </p>

                        <div class="d-grid gap-2">

                            <!-- Tombol edit -->
                            <a href="{{ route('tickets.edit', $ticket) }}"
                               class="btn btn-warning py-2">

                                <i class="bi bi-pencil-square me-1"></i>

                                Edit Laporan

                            </a>

                            <!-- Tombol hapus -->
                            <button type="button"
                                    class="btn btn-outline-danger py-2"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteModal">

                                <i class="bi bi-trash me-1"></i>

                                Hapus Laporan

                            </button>

                        </div>

                    </div>

                </div>

            @endif

        </div>

    </div>

    <!-- Footer -->
    <footer class="text-center text-muted small mt-5">

        &copy; {{ date('Y') }} HunianHub.
        Sistem Informasi Pengelolaan Hunian.

    </footer>

</main>

<!-- Modal konfirmasi hapus -->
@if ($canModify)

    <div class="modal fade"
         id="deleteModal"
         tabindex="-1"
         aria-labelledby="deleteModalLabel"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold"
                        id="deleteModalLabel">

                        Konfirmasi Hapus Laporan

                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Tutup">
                    </button>

                </div>

                <div class="modal-body text-center p-4">

                    <i class="bi bi-exclamation-triangle
                              text-danger display-4"></i>

                    <h5 class="fw-bold mt-3">

                        Hapus laporan ini?

                    </h5>

                    <p class="text-muted">

                        Laporan yang telah dihapus tidak
                        dapat dikembalikan.

                    </p>

                    <strong>
                        {{ $ticket->judul }}
                    </strong>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">

                        Batal

                    </button>

                    <form action="{{ route('tickets.destroy', $ticket) }}"
                          method="POST">

                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                class="btn btn-danger">

                            <i class="bi bi-trash me-1"></i>

                            Ya, Hapus Laporan

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

@endif

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
