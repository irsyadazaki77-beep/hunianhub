<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tiket Laporan | HunianHub</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body {
            background-color: #f4f6f9;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .navbar {
            min-height: 65px;
        }

        .page-title {
            font-weight: 700;
        }

        .summary-card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,.05);
            height: 100%;
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .table-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
        }

        .table th {
            background-color: #f8fafc;
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            padding: 16px;
        }

        .table td {
            padding: 16px;
            vertical-align: middle;
            font-size: 14px;
        }

        .status-badge {
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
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

        .status-default {
            background-color: #e2e8f0;
            color: #475569;
        }

        .action-button {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .empty-state {
            padding: 65px 20px;
            text-align: center;
        }

        .empty-state i {
            font-size: 60px;
            color: #94a3b8;
        }
    </style>
</head>

<body>

<!-- Navbar -->
<nav class="navbar navbar-dark bg-primary">
    <div class="container">

        <a class="navbar-brand fw-bold"
           href="{{ route('tickets.index') }}">
            <i class="bi bi-buildings me-2"></i>
            HunianHub
        </a>

        <div class="d-flex align-items-center gap-3 text-white">

            <span>
                <i class="bi bi-person-circle me-1"></i>
                {{ auth()->user()->name }}
            </span>

            <span class="badge bg-light text-primary">
                {{ ucfirst(auth()->user()->role) }}
            </span>

        </div>

    </div>
</nav>

@php
    $user = auth()->user();

    $canCreate = $user->role === 'penghuni'
        && $user->unit_id !== null;

    $pageTickets = collect($tickets->items ?? []);

    if ($tickets instanceof \Illuminate\Contracts\Pagination\Paginator) {
        $pageTickets = collect($tickets->items());
    } else {
        $pageTickets = collect($tickets);
    }

    $totalLaporan = $pageTickets->count();
    $totalPending = $pageTickets->where('status', 'pending')->count();
    $totalProses = $pageTickets->where('status', 'proses')->count();
    $totalSelesai = $pageTickets->where('status', 'selesai')->count();
@endphp

<main class="container py-5">

    <!-- Header halaman -->
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h2 class="page-title mb-1">
                Tiket Laporan
            </h2>

            <p class="text-muted mb-0">

                @if ($user->role === 'admin')
                    Pantau seluruh laporan permasalahan penghuni.
                @else
                    Kelola dan pantau laporan permasalahan hunian Anda.
                @endif

            </p>
        </div>

        @if ($canCreate)
            <a href="{{ route('tickets.create') }}"
               class="btn btn-primary px-4 py-2">

                <i class="bi bi-plus-circle me-2"></i>
                Buat Laporan

            </a>
        @endif

    </div>

    @if ($user->role === 'penghuni' && !$user->unit_id)
        <div class="alert alert-warning">
            Akun Anda belum terhubung dengan unit hunian.
            Hubungi administrator untuk membuat laporan.
        </div>
    @endif

    <!-- Pesan sukses -->
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">

            <i class="bi bi-check-circle me-2"></i>

            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>
    @endif

    <!-- Pesan error -->
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">

            <i class="bi bi-exclamation-circle me-2"></i>

            {{ session('error') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>

        </div>
    @endif

    <!-- Ringkasan laporan -->
    <p class="small text-muted mb-2">
        Ringkasan laporan pada halaman ini
    </p>

    <div class="row g-3 mb-4">

        <!-- Total -->
        <div class="col-6 col-lg-3">

            <div class="card summary-card">
                <div class="card-body">

                    <div class="summary-icon bg-primary-subtle
                                text-primary mb-3">

                        <i class="bi bi-ticket-perforated"></i>

                    </div>

                    <p class="text-muted small mb-1">
                        Total Laporan
                    </p>

                    <h3 class="fw-bold mb-0">
                        {{ $totalLaporan }}
                    </h3>

                </div>
            </div>

        </div>

        <!-- Pending -->
        <div class="col-6 col-lg-3">

            <div class="card summary-card">
                <div class="card-body">

                    <div class="summary-icon bg-warning-subtle
                                text-warning mb-3">

                        <i class="bi bi-clock-history"></i>

                    </div>

                    <p class="text-muted small mb-1">
                        Pending
                    </p>

                    <h3 class="fw-bold mb-0">
                        {{ $totalPending }}
                    </h3>

                </div>
            </div>

        </div>

        <!-- Proses -->
        <div class="col-6 col-lg-3">

            <div class="card summary-card">
                <div class="card-body">

                    <div class="summary-icon bg-info-subtle
                                text-info mb-3">

                        <i class="bi bi-tools"></i>

                    </div>

                    <p class="text-muted small mb-1">
                        Dalam Proses
                    </p>

                    <h3 class="fw-bold mb-0">
                        {{ $totalProses }}
                    </h3>

                </div>
            </div>

        </div>

        <!-- Selesai -->
        <div class="col-6 col-lg-3">

            <div class="card summary-card">
                <div class="card-body">

                    <div class="summary-icon bg-success-subtle
                                text-success mb-3">

                        <i class="bi bi-check-circle"></i>

                    </div>

                    <p class="text-muted small mb-1">
                        Selesai
                    </p>

                    <h3 class="fw-bold mb-0">
                        {{ $totalSelesai }}
                    </h3>

                </div>
            </div>

        </div>

    </div>

    <!-- Tabel laporan -->
    <div class="card table-card">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-1">
                Daftar Laporan
            </h5>

            <p class="text-muted small mb-4">
                Informasi dan perkembangan tiket laporan.
            </p>

            @if ($pageTickets->isNotEmpty())

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>No. Tiket</th>
                                <th>Judul Laporan</th>

                                @if ($user->role === 'admin')
                                    <th>Pelapor</th>
                                    <th>Unit</th>
                                @endif

                                <th>Kategori</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($pageTickets as $ticket)

                                <tr>

                                    <td class="fw-semibold">
                                        #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}
                                    </td>

                                    <td>

                                        <div class="fw-semibold">
                                            {{ $ticket->judul }}
                                        </div>

                                        <small class="text-muted">
                                            {{ \Illuminate\Support\Str::limit($ticket->deskripsi, 45) }}
                                        </small>

                                    </td>

                                    @if ($user->role === 'admin')

                                        <td>
                                            {{ $ticket->user?->name ?? '-' }}
                                        </td>

                                        <td>
                                            {{ $ticket->unit?->nama_unit ?? '-' }}
                                        </td>

                                    @endif

                                    <td>
                                        {{ $ticket->kategori === 'wifi'
                                            ? 'WiFi'
                                            : ucfirst($ticket->kategori) }}
                                    </td>

                                    <td>
                                        {{ $ticket->created_at?->format('d/m/Y') ?? '-' }}
                                    </td>

                                    <td>

                                        @switch($ticket->status)

                                            @case('pending')
                                                <span class="status-badge status-pending">
                                                    <i class="bi bi-clock me-1"></i>
                                                    Pending
                                                </span>
                                                @break

                                            @case('proses')
                                                <span class="status-badge status-proses">
                                                    <i class="bi bi-tools me-1"></i>
                                                    Proses
                                                </span>
                                                @break

                                            @case('selesai')
                                                <span class="status-badge status-selesai">
                                                    <i class="bi bi-check-circle me-1"></i>
                                                    Selesai
                                                </span>
                                                @break

                                            @default
                                                <span class="status-badge status-default">
                                                    {{ ucfirst($ticket->status) }}
                                                </span>

                                        @endswitch

                                    </td>

                                    <td>

                                        <div class="d-flex justify-content-center gap-2">

                                            <!-- Detail -->
                                            <a href="{{ route('tickets.show', $ticket) }}"
                                               class="btn btn-outline-primary action-button"
                                               title="Lihat detail"
                                               aria-label="Lihat detail">

                                                <i class="bi bi-eye"></i>

                                            </a>

                                            @if (
                                                $user->role === 'penghuni'
                                                && (int) $ticket->user_id === (int) $user->id
                                                && $ticket->status === 'pending'
                                            )

                                                <!-- Edit -->
                                                <a href="{{ route('tickets.edit', $ticket) }}"
                                                   class="btn btn-outline-warning action-button"
                                                   title="Edit laporan"
                                                   aria-label="Edit laporan">

                                                    <i class="bi bi-pencil-square"></i>

                                                </a>

                                                <!-- Hapus -->
                                                <form action="{{ route('tickets.destroy', $ticket) }}"
                                                      method="POST"
                                                      class="delete-form">

                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                            class="btn btn-outline-danger action-button"
                                                            title="Hapus laporan"
                                                            aria-label="Hapus laporan">

                                                        <i class="bi bi-trash"></i>

                                                    </button>

                                                </form>

                                            @endif

                                        </div>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                <!-- Pagination -->
                @if ($tickets instanceof \Illuminate\Contracts\Pagination\Paginator)

                    <div class="mt-4">
                        {{ $tickets->links('pagination::bootstrap-5') }}
                    </div>

                @endif

            @else

                <!-- Jika belum ada laporan -->
                <div class="empty-state">

                    <i class="bi bi-inbox"></i>

                    <h5 class="fw-bold mt-3">
                        Belum Ada Laporan
                    </h5>

                    <p class="text-muted">
                        Belum terdapat tiket laporan yang dapat ditampilkan.
                    </p>

                    @if ($canCreate)

                        <a href="{{ route('tickets.create') }}"
                           class="btn btn-primary">

                            <i class="bi bi-plus-circle me-1"></i>
                            Buat Laporan Pertama

                        </a>

                    @endif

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

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Konfirmasi hapus -->
<script>
    document.querySelectorAll('.delete-form').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            event.preventDefault();

            if (typeof Swal === 'undefined') {
                if (window.confirm('Yakin ingin menghapus laporan ini?')) {
                    form.submit();
                }

                return;
            }

            Swal.fire({
                title: 'Hapus laporan?',
                text: 'Laporan yang dihapus tidak dapat dikembalikan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function (result) {

                if (result.isConfirmed) {
                    form.submit();
                }

            });

        });

    });
</script>

</body>
</html>
