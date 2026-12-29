<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — HunianHub</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <div class="d-flex flex-column flex-lg-row min-vh-100">
        <!-- Role-Aware Airy Neo-Bento Sidebar (Offcanvas on mobile) -->
        <aside class="sidebar-light offcanvas-lg offcanvas-start d-flex flex-column p-3" tabindex="-1" id="dashboardSidebar" aria-labelledby="dashboardSidebarLabel">
            <div class="d-flex align-items-center justify-content-between mb-4 px-2">
                <a href="{{ route('home') }}" id="dashboardSidebarLabel" class="d-flex align-items-center gap-2 text-dark text-decoration-none fw-bold fs-5">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-lime text-dark flex-shrink-0" style="width: 34px; height: 34px; border: 1px solid #9fd940;">
                        <i class="bi bi-houses-fill fs-6"></i>
                    </span>
                    <span>HunianHub</span>
                </a>
                <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#dashboardSidebar" aria-label="Tutup Menu"></button>
            </div>

            @if (Auth::user()?->role === 'admin')
                <div class="sidebar-label">Panel Pengelola</div>
                <ul class="nav flex-column gap-1 mb-3">
                    <li class="nav-item">
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard', 'dashboard') ? 'active' : '' }}">
                            <i class="bi bi-grid-1x2"></i>
                            <span>Dashboard Pengelola</span>
                        </a>
                    </li>
                </ul>

                <div class="sidebar-label">Operasional</div>
                <ul class="nav flex-column gap-1 mb-3">
                    <li class="nav-item">
                        <a href="{{ route('units.index') }}" class="nav-link {{ request()->routeIs('units.*') ? 'active' : '' }}">
                            <i class="bi bi-building"></i>
                            <span>Unit &amp; Kamar</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        @php
                            $pendingRtCount = \App\Models\User::where('role', 'penghuni')
                                ->where('status_lapor_rt', 'menunggu_verifikasi')
                                ->count();
                        @endphp
                        <a href="{{ route('admin.penghuni.index') }}" class="nav-link {{ request()->routeIs('admin.penghuni.*') ? 'active' : '' }}">
                            <i class="bi bi-person-vcard"></i>
                            <span class="flex-grow-1">Penduduk Nonpermanen</span>
                            @if ($pendingRtCount > 0)
                                <span class="badge-nav-count">{{ $pendingRtCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        @php
                            $pendingTiketCount = \App\Models\TiketLaporan::where('status', 'pending')->count();
                        @endphp
                        <a href="{{ route('penanganan.dashboard') }}" class="nav-link {{ request()->routeIs('penanganan.dashboard', 'penanganan.tiket.*') ? 'active' : '' }}">
                            <i class="bi bi-activity"></i>
                            <span class="flex-grow-1">Tracking Laporan</span>
                            @if ($pendingTiketCount > 0)
                                <span class="badge-nav-count">{{ $pendingTiketCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('penanganan.riwayat.index') }}" class="nav-link {{ request()->routeIs('penanganan.riwayat.*') ? 'active' : '' }}">
                            <i class="bi bi-clipboard2-check"></i>
                            <span>Riwayat Penanganan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        @php
                            $pendingTagihanCount = \App\Models\TagihanIuran::where('status', 'menunggu_verifikasi')->count();
                        @endphp
                        <a href="{{ route('tagihan.index') }}" class="nav-link {{ request()->routeIs('tagihan.*') ? 'active' : '' }}">
                            <i class="bi bi-receipt"></i>
                            <span class="flex-grow-1">Kelola Tagihan</span>
                            @if ($pendingTagihanCount > 0)
                                <span class="badge-nav-count">{{ $pendingTagihanCount }}</span>
                            @endif
                        </a>
                    </li>
                </ul>
            @else
                <div class="sidebar-label">Portal Penghuni</div>
                <ul class="nav flex-column gap-1 mb-3">
                    <li class="nav-item">
                        <a href="{{ route('penghuni.dashboard') }}" class="nav-link {{ request()->routeIs('penghuni.dashboard', 'dashboard') ? 'active' : '' }}">
                            <i class="bi bi-grid-1x2"></i>
                            <span>Dashboard Saya</span>
                        </a>
                    </li>
                </ul>

                <div class="sidebar-label">Layanan Saya</div>
                <ul class="nav flex-column gap-1 mb-3">
                    <li class="nav-item">
                        <a href="{{ route('tickets.index') }}" class="nav-link {{ request()->routeIs('tickets.*', 'penanganan.tiket.*') ? 'active' : '' }}">
                            <i class="bi bi-ticket-detailed"></i>
                            <span>Laporan Saya</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('tagihan.index') }}" class="nav-link {{ request()->routeIs('tagihan.*') ? 'active' : '' }}">
                            <i class="bi bi-receipt"></i>
                            <span>Tagihan &amp; Kuitansi</span>
                        </a>
                    </li>
                </ul>
            @endif

            <div class="sidebar-label">Akun</div>
            <ul class="nav flex-column gap-1 mb-auto">
                <li class="nav-item">
                    <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                        <i class="bi bi-person"></i>
                        <span>Profil Saya</span>
                    </a>
                </li>
            </ul>

            <div class="border-top pt-3 mt-3 px-2">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-dark text-white fw-semibold small flex-shrink-0" style="width: 34px; height: 34px;">
                        {{ strtoupper(substr(Auth::user()?->name ?? 'U', 0, 1)) }}
                    </span>
                    <div class="overflow-hidden">
                        <div class="fw-semibold text-dark small text-truncate">{{ Auth::user()?->name }}</div>
                        <div class="text-muted text-uppercase" style="font-size: 0.7rem;">{{ Auth::user()?->role }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-pill btn-sm w-100">
                        <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex-grow-1 d-flex flex-column min-w-0" style="min-width: 0;">
            <header class="topbar-light px-3 px-md-4 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2 gap-md-3">
                    <button class="btn btn-white bg-white border btn-sm rounded-3 d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#dashboardSidebar" aria-controls="dashboardSidebar" aria-label="Buka Menu">
                        <i class="bi bi-list fs-5 lh-1"></i>
                    </button>
                    <h6 class="fw-bold mb-0 text-dark">@yield('page_title', 'Dashboard')</h6>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('home') }}" class="btn bg-white border btn-pill btn-sm px-3 text-dark">
                        <i class="bi bi-house-door me-1"></i>Portal
                    </a>
                    @if (Auth::user()?->role === 'penghuni' && Auth::user()?->unit_id)
                        <a href="{{ route('tickets.create') }}" class="btn btn-primary btn-pill btn-sm px-3 fw-semibold">
                            <i class="bi bi-plus-lg me-1"></i>Buat Laporan
                        </a>
                    @elseif (Auth::user()?->role === 'admin')
                        <a href="{{ route('penanganan.riwayat.create') }}" class="btn btn-primary btn-pill btn-sm px-3 fw-semibold">
                            <i class="bi bi-plus-lg me-1"></i>Catat Penanganan
                        </a>
                    @endif
                </div>
            </header>

            <main class="p-3 p-md-4 flex-grow-1" style="padding-bottom: 6.5rem !important;">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @if (session('success'))
        <script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: @json(session('success')),
                timer: 3200,
                timerProgressBar: true,
                showConfirmButton: false,
                customClass: { popup: 'hh-swal-toast' },
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer);
                    toast.addEventListener('mouseleave', Swal.resumeTimer);
                }
            });
        </script>
    @endif
    @if (session('warning'))
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian',
                text: @json(session('warning'))
            });
        </script>
    @endif
    @if (session('error'))
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: @json(session('error'))
            });
        </script>
    @endif
    @if ($errors->any())
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Periksa Input',
                text: @json($errors->first())
            });
        </script>
    @endif
    @stack('scripts')
    @include('components.teras-widget')
</body>
</html>
