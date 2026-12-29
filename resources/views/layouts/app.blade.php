<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HunianHub') — Portal Penghuni &amp; Fasilitas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top py-2">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2 text-dark" href="{{ route('home') }}">
                <span class="bg-lime text-dark rounded-3 px-2 py-1 fs-6 border" style="border-color: #9fd940 !important;">
                    <i class="bi bi-houses-fill"></i>
                </span>
                <span>HunianHub</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active fw-semibold text-primary' : 'text-secondary' }}" href="{{ route('home') }}">Portal Hunian</a>
                    </li>
                    @auth
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active fw-semibold text-primary' : 'text-secondary' }}" href="{{ route('dashboard') }}">Dashboard</a>
                        </li>
                    @endauth
                </ul>

                <ul class="navbar-nav ms-auto align-items-lg-center gap-2 pb-2 pb-lg-0">
                    @guest
                        <li class="nav-item">
                            <a class="btn btn-outline-primary btn-pill btn-sm px-3 fw-medium" href="{{ route('login') }}">
                                Masuk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-pill btn-sm px-3 fw-semibold" href="{{ route('register') }}">
                                Daftar Penghuni
                            </a>
                        </li>
                    @else
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-dark fw-semibold" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1 text-dark"></i>{{ Auth::user()->name }}
                                <span class="badge bg-lime ms-1 text-uppercase rounded-pill">{{ Auth::user()->role }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                                <li>
                                    <a class="dropdown-item" href="{{ route('dashboard') }}">
                                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @if (session('success'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-top py-3 mt-5">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center text-muted small gap-2">
            <span>&copy; {{ date('Y') }} <strong>HunianHub</strong> &middot; Kelompok 6 PAW &middot; SDG 11</span>
            <span>Sistem Informasi &middot; Telkom University Surabaya</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
