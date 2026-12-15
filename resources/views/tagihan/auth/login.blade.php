<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Testing — HunianHub</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h4 class="fw-bold text-primary mb-1">HunianHub</h4>
                        <p class="text-muted small mb-4">Login sementara untuk uji coba fitur Tagihan Iuran</p>

                        @if ($errors->any())
                            <div class="alert alert-danger small">{{ $errors->first() }}</div>
                        @endif

                        <form action="{{ route('login.post') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="email" class="form-label fw-semibold">Email</label>
                                <input type="email" name="email" id="email" value="{{ old('email') }}"
                                       class="form-control" placeholder="admin@hunianhub.test" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <input type="password" name="password" id="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Masuk</button>
                        </form>

                        <hr class="my-4">
                        <div class="small text-muted">
                            <div class="fw-semibold mb-1">Akun Seeder (password: <code>password</code>):</div>
                            <div>Admin: <code>admin@hunianhub.test</code></div>
                            <div>Penghuni 1: <code>budi@hunianhub.test</code></div>
                            <div>Penghuni 2: <code>siti@hunianhub.test</code></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>