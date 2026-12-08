<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tagihan Iuran') — HunianHub</title>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('tagihan.index') }}">
                <i class="bi bi-buildings me-1"></i> HunianHub
                <span class="badge bg-light text-primary ms-1 fw-semibold" style="font-size: 0.7rem;">SDG 11</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('tagihan.*') ? 'active fw-semibold' : '' }}"
                           href="{{ route('tagihan.index') }}">
                            <i class="bi bi-receipt me-1"></i> Tagihan Iuran
                        </a>
                    </li>
                </ul>

                @auth
                    <div class="d-flex align-items-center gap-3 text-white">
                        <div class="text-end lh-sm">
                            <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                            <span class="badge {{ auth()->user()->role === 'admin' ? 'bg-warning text-dark' : 'bg-info text-dark' }}" style="font-size: 0.68rem;">
                                {{ auth()->user()->role === 'admin' ? 'Admin / Pengelola' : 'Penghuni' }}
                            </span>
                        </div>

                        @if (Route::has('logout'))
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-outline-light btn-sm">
                                    <i class="bi bi-box-arrow-right"></i> Keluar
                                </button>
                            </form>
                        @endif
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container py-4">
        @yield('content')
    </main>

    <script>
        // Flash message otomatis dengan SweetAlert2
        @if (session('success'))
            Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')), timer: 2800, showConfirmButton: false });
        @elseif (session('error'))
            Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')) });
        @elseif (session('warning'))
            Swal.fire({ icon: 'warning', title: 'Perhatian', text: @json(session('warning')) });
        @elseif (session('info'))
            Swal.fire({ icon: 'info', title: 'Informasi', text: @json(session('info')) });
        @endif

        // Konfirmasi SweetAlert2 untuk form dengan class .form-confirm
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