<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tracking & Penanganan') — HunianHub</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <div class="d-flex flex-column flex-lg-row min-vh-100">
        @auth
        <!-- Role-Aware Warm Stone Sidebar (selaras dengan branch develop) -->
        <aside class="sidebar-light d-flex flex-column p-3">
            <a href="{{ Route::has('home') ? route('home') : route('penanganan.dashboard') }}" class="d-flex align-items-center gap-2 text-dark text-decoration-none fw-bold fs-5 mb-4 px-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-primary text-white" style="width: 32px; height: 32px;">
                    <i class="bi bi-houses-fill fs-6"></i>
                </span>
                <span>HunianHub</span>
            </a>

            @if (auth()->user()?->role === 'admin')
                @if (Route::has('admin.dashboard'))
                    <div class="sidebar-label">Panel Pengelola</div>
                    <ul class="nav flex-column gap-1 mb-3">
                        <li class="nav-item">
                            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard', 'dashboard') ? 'active' : '' }}">
                                <i class="bi bi-grid-1x2"></i>
                                <span>Dashboard Admin</span>
                            </a>
                        </li>
                    </ul>
                @endif

                <div class="sidebar-label">Operasional</div>
                <ul class="nav flex-column gap-1 mb-3">
                    @if (Route::has('units.index'))
                        <li class="nav-item">
                            <a href="{{ route('units.index') }}" class="nav-link {{ request()->routeIs('units.*') ? 'active' : '' }}">
                                <i class="bi bi-building"></i>
                                <span>Unit &amp; Kamar</span>
                            </a>
                        </li>
                    @endif
                    @if (Route::has('admin.penghuni.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.penghuni.index') }}" class="nav-link {{ request()->routeIs('admin.penghuni.*') ? 'active' : '' }}">
                                <i class="bi bi-person-vcard"></i>
                                <span>Penduduk Nonpermanen</span>
                            </a>
                        </li>
                    @endif
                    <li class="nav-item">
                        <a href="{{ route('penanganan.dashboard') }}" class="nav-link {{ request()->routeIs('penanganan.dashboard', 'penanganan.tiket.*') ? 'active' : '' }}">
                            <i class="bi bi-activity"></i>
                            <span>Tracking Laporan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('penanganan.riwayat.index') }}" class="nav-link {{ request()->routeIs('penanganan.riwayat.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-check"></i>
                            <span>Riwayat Penanganan</span>
                        </a>
                    </li>
                    @if (Route::has('tagihan.index'))
                        <li class="nav-item">
                            <a href="{{ route('tagihan.index') }}" class="nav-link {{ request()->routeIs('tagihan.*') ? 'active' : '' }}">
                                <i class="bi bi-receipt"></i>
                                <span>Tagihan Iuran</span>
                            </a>
                        </li>
                    @endif
                </ul>
            @else
                <div class="sidebar-label">Portal Penghuni</div>
                <ul class="nav flex-column gap-1 mb-3">
                    @if (Route::has('penghuni.dashboard'))
                        <li class="nav-item">
                            <a href="{{ route('penghuni.dashboard') }}" class="nav-link {{ request()->routeIs('penghuni.dashboard') ? 'active' : '' }}">
                                <i class="bi bi-grid-1x2"></i>
                                <span>Dashboard Saya</span>
                            </a>
                        </li>
                    @endif
                    <li class="nav-item">
                        <a href="{{ route('penanganan.dashboard') }}" class="nav-link {{ request()->routeIs('penanganan.dashboard', 'penanganan.tiket.*') ? 'active' : '' }}">
                            <i class="bi bi-activity"></i>
                            <span>Tracking Laporan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('penanganan.riwayat.index') }}" class="nav-link {{ request()->routeIs('penanganan.riwayat.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-check"></i>
                            <span>Riwayat Penanganan</span>
                        </a>
                    </li>
                </ul>

                @if (Route::has('tickets.index') || Route::has('tagihan.index'))
                    <div class="sidebar-label">Layanan Saya</div>
                    <ul class="nav flex-column gap-1 mb-3">
                        @if (Route::has('tickets.index'))
                            <li class="nav-item">
                                <a href="{{ route('tickets.index') }}" class="nav-link {{ request()->routeIs('tickets.*') ? 'active' : '' }}">
                                    <i class="bi bi-ticket-detailed"></i>
                                    <span>Laporan Saya</span>
                                </a>
                            </li>
                        @endif
                        @if (Route::has('tagihan.index'))
                            <li class="nav-item">
                                <a href="{{ route('tagihan.index') }}" class="nav-link {{ request()->routeIs('tagihan.*') ? 'active' : '' }}">
                                    <i class="bi bi-receipt"></i>
                                    <span>Tagihan &amp; Kuitansi</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                @endif
            @endif

            @if (Route::has('profile.edit'))
                <div class="sidebar-label">Akun</div>
                <ul class="nav flex-column gap-1 mb-auto">
                    <li class="nav-item">
                        <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="bi bi-person"></i>
                            <span>Profil Saya</span>
                        </a>
                    </li>
                </ul>
            @else
                <div class="mb-auto"></div>
            @endif

            @auth
                <div class="border-top pt-3 mt-3 px-2">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-dark text-white fw-semibold small flex-shrink-0" style="width: 34px; height: 34px;">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        </span>
                        <div class="overflow-hidden">
                            <div class="fw-semibold text-dark small text-truncate">{{ auth()->user()->name }}</div>
                            <div class="text-muted text-uppercase" style="font-size: 0.7rem;">{{ auth()->user()->role }}</div>
                        </div>
                    </div>
                    @if (Route::has('logout'))
                        <form action="{{ route('logout') }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                <i class="bi bi-box-arrow-right me-1"></i>Keluar
                            </button>
                        </form>
                    @endif
                </div>
            @endauth
        </aside>

        <!-- Main Workspace -->
        <div class="flex-grow-1 d-flex flex-column min-w-0 overflow-hidden">
            <header class="topbar-light px-4 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-3">
                    <h6 class="fw-bold mb-0 text-dark">@yield('page_title', 'Tracking & Penanganan')</h6>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if (Route::has('home'))
                        <a href="{{ route('home') }}" class="btn btn-light border btn-sm text-secondary">
                            <i class="bi bi-house-door me-1"></i>Portal
                        </a>
                    @endif
                    @if (auth()->user()?->role === 'admin')
                        <a href="{{ route('penanganan.riwayat.create') }}" class="btn btn-dark btn-sm fw-semibold text-nowrap">
                            <i class="bi bi-plus-lg me-1"></i>Catat Penanganan
                        </a>
                    @elseif (Route::has('tickets.create') && auth()->user()?->unit_id)
                        <a href="{{ route('tickets.create') }}" class="btn btn-dark btn-sm fw-semibold text-nowrap">
                            <i class="bi bi-plus-lg me-1"></i>Buat Laporan
                        </a>
                    @endif
                </div>
            </header>
        @else
        <div class="flex-grow-1 d-flex flex-column min-w-0">
        @endauth

            <main class="p-4 flex-grow-1">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        @if (session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')), timer: 2500, showConfirmButton: false });
        @elseif (session('error'))
            Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')) });
        @elseif (session('warning'))
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: @json(session('warning')) });
        @elseif (session('info'))
            Swal.fire({ icon: 'info', title: 'Informasi', text: @json(session('info')) });
        @endif

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form.classList.contains('form-confirm')) return;

            e.preventDefault();
            Swal.fire({
                title: form.dataset.title || 'Yakin melanjutkan?',
                text: form.dataset.text || 'Tindakan ini akan memproses data.',
                icon: form.dataset.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: form.dataset.confirmColor || '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: form.dataset.confirmText || 'Ya, Lanjutkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
