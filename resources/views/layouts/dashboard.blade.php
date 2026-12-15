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
<body class="bg-light">
    <div class="d-flex flex-column flex-lg-row min-vh-100">
        <!-- Sidebar -->
        <aside class="sidebar-nav d-flex flex-column p-3">
            <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold fs-5 mb-3 px-2">
                <span class="bg-primary text-white rounded-2 px-2 py-1 fs-6">
                    <i class="bi bi-houses-fill"></i>
                </span>
                <span>HunianHub</span>
            </a>
            <hr class="border-secondary opacity-25 mt-0">

            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                </li>
                @if (Auth::user()->role === 'admin')
                    <li class="nav-item">
                        <a href="{{ route('units.index') }}" class="nav-link {{ request()->routeIs('units.*') ? 'active' : '' }}">
                            <i class="bi bi-building me-2"></i>Manajemen Unit
                        </a>
                    </li>
                @endif
                <li class="nav-item">
                    <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                        <i class="bi bi-person-gear me-2"></i>Profil Saya
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link disabled opacity-50" title="Dikerjakan di branch daniel-tiket-laporan">
                        <i class="bi bi-wrench-adjustable me-2"></i>Tiket Laporan <small class="badge bg-secondary ms-1">Soon</small>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link disabled opacity-50" title="Dikerjakan di branch nabil-penanganan-tracking">
                        <i class="bi bi-list-check me-2"></i>Tracking Penanganan <small class="badge bg-secondary ms-1">Soon</small>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link disabled opacity-50" title="Dikerjakan di branch deva-tagihan-pdf">
                        <i class="bi bi-receipt me-2"></i>Tagihan &amp; Iuran <small class="badge bg-secondary ms-1">Soon</small>
                    </a>
                </li>
            </ul>

            <hr class="border-secondary opacity-25">
            <div class="px-2">
                <div class="small text-white-50">Masuk sebagai</div>
                <div class="fw-semibold text-white text-truncate">{{ Auth::user()->name }}</div>
                <span class="badge bg-success text-uppercase mt-1">{{ Auth::user()->role }}</span>
                <form action="{{ route('logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100">
                        <i class="bi bi-box-arrow-right me-1"></i>Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-grow-1 d-flex flex-column">
            <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">@yield('page_title', 'Dashboard')</h5>
                <a href="{{ route('home') }}" class="btn btn-outline-success btn-sm">
                    <i class="bi bi-house-door me-1"></i>Beranda Publik
                </a>
            </header>

            <main class="p-4 flex-grow-1">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @if (session('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: @json(session('success')),
                timer: 2500,
                showConfirmButton: false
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
</body>
</html>
