<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Laporan | HunianHub</title>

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

        .page-title {
            font-weight: 700;
        }

        .form-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.05);
        }

        .form-label {
            font-weight: 600;
            font-size: 14px;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            padding: 12px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13,110,253,.1);
        }

        .required {
            color: #dc3545;
        }

        .photo-container {
            background-color: #f8fafc;
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .photo-preview {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 10px;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .ticket-info {
            background-color: #f8fafc;
            border-radius: 10px;
            padding: 16px;
        }

        .btn {
            border-radius: 8px;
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

        <div class="text-white">

            <i class="bi bi-person-circle me-1"></i>
            {{ auth()->user()->name }}

        </div>

    </div>

</nav>

<main class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <!-- Navigasi kembali -->
            <a href="{{ route('tickets.index') }}"
               class="text-decoration-none d-inline-block mb-4">

                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Daftar Laporan

            </a>

            <!-- Header halaman -->
            <div class="mb-4">

                <h2 class="page-title mb-2">
                    Edit Laporan
                </h2>

                <p class="text-muted">
                    Perbarui informasi laporan permasalahan hunian Anda.
                </p>

            </div>

            <!-- Informasi tiket -->
            <div class="ticket-info mb-4">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-3">

                    <div>

                        <small class="text-muted">
                            Nomor Tiket
                        </small>

                        <h5 class="fw-bold mb-0">

                            #{{ str_pad($ticket->id, 4, '0', STR_PAD_LEFT) }}

                        </h5>

                    </div>

                    <span class="status-pending">

                        <i class="bi bi-clock me-1"></i>
                        Pending

                    </span>

                </div>

            </div>

            <!-- Informasi batasan edit -->
            <div class="alert alert-info">

                <i class="bi bi-info-circle me-2"></i>

                Laporan hanya dapat diubah selama masih
                berstatus Pending dan belum diproses oleh admin.

            </div>

            <!-- Pesan error validasi -->
            @if ($errors->any())

                <div class="alert alert-danger">

                    <strong>
                        <i class="bi bi-exclamation-circle me-1"></i>
                        Periksa kembali data laporan.
                    </strong>

                    <ul class="mb-0 mt-2">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif

            <!-- Pesan error dari controller -->
            @if (session('error'))

                <div class="alert alert-danger">

                    {{ session('error') }}

                </div>

            @endif

            <!-- Form edit laporan -->
            <div class="card form-card">

                <div class="card-body p-4 p-md-5">

                    <form action="{{ route('tickets.update', $ticket) }}"
                          method="POST"
                          enctype="multipart/form-data">

                        @csrf
                        @method('PUT')

                        <!-- Judul laporan -->
                        <div class="mb-4">

                            <label for="judul" class="form-label">

                                Judul Laporan
                                <span class="required">*</span>

                            </label>

                            <input
                                type="text"
                                name="judul"
                                id="judul"
                                class="form-control @error('judul') is-invalid @enderror"
                                value="{{ old('judul', $ticket->judul) }}"
                                placeholder="Masukkan judul laporan"
                                maxlength="255"
                                required
                            >

                            @error('judul')

                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>

                            @enderror

                        </div>

                        <!-- Kategori laporan -->
                        <div class="mb-4">

                            <label for="kategori" class="form-label">

                                Kategori
                                <span class="required">*</span>

                            </label>

                            <select
                                name="kategori"
                                id="kategori"
                                class="form-select @error('kategori') is-invalid @enderror"
                                required
                            >

                                <option value="">
                                    Pilih kategori laporan
                                </option>

                                <option value="air"
                                    @selected(old('kategori', $ticket->kategori) === 'air')>
                                    Air
                                </option>

                                <option value="listrik"
                                    @selected(old('kategori', $ticket->kategori) === 'listrik')>
                                    Listrik
                                </option>

                                <option value="wifi"
                                    @selected(old('kategori', $ticket->kategori) === 'wifi')>
                                    WiFi
                                </option>

                                <option value="kebersihan"
                                    @selected(old('kategori', $ticket->kategori) === 'kebersihan')>
                                    Kebersihan
                                </option>

                                <option value="lainnya"
                                    @selected(old('kategori', $ticket->kategori) === 'lainnya')>
                                    Lainnya
                                </option>

                            </select>

                            @error('kategori')

                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>

                            @enderror

                        </div>

                        <!-- Deskripsi laporan -->
                        <div class="mb-4">

                            <label for="deskripsi" class="form-label">

                                Deskripsi Permasalahan
                                <span class="required">*</span>

                            </label>

                            <textarea
                                name="deskripsi"
                                id="deskripsi"
                                rows="6"
                                class="form-control @error('deskripsi') is-invalid @enderror"
                                placeholder="Jelaskan permasalahan yang terjadi"
                                required
                            >{{ old('deskripsi', $ticket->deskripsi) }}</textarea>

                            @error('deskripsi')

                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>

                            @enderror

                        </div>

                        <!-- Foto bukti sebelumnya -->
                        @if ($ticket->foto_bukti)

                            <div class="mb-4">

                                <label class="form-label">
                                    Foto Bukti Saat Ini
                                </label>

                                <div class="photo-container">

                                    <img
                                        src="{{ route('tickets.photo', $ticket) }}"
                                        alt="Foto bukti laporan sebelumnya"
                                        class="photo-preview"
                                    >

                                    <p class="text-muted small mt-3 mb-0">

                                        Foto ini akan tetap digunakan
                                        apabila Anda tidak mengunggah
                                        foto baru.

                                    </p>

                                </div>

                            </div>

                        @endif

                        <!-- Upload foto baru -->
                        <div class="mb-4">

                            <label for="foto_bukti" class="form-label">

                                {{ $ticket->foto_bukti
                                    ? 'Ganti Foto Bukti'
                                    : 'Tambahkan Foto Bukti' }}

                            </label>

                            <input
                                type="file"
                                name="foto_bukti"
                                id="foto_bukti"
                                class="form-control @error('foto_bukti') is-invalid @enderror"
                                accept="image/jpeg,image/png,image/webp"
                            >

                            <div class="form-text">

                                Format JPG, JPEG, PNG, atau WEBP.
                                Pengunggahan foto baru bersifat opsional.

                            </div>

                            @error('foto_bukti')

                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>

                            @enderror

                            <!-- Preview foto baru -->
                            <div id="previewContainer"
                                 class="photo-container mt-3 d-none">

                                <p class="fw-semibold mb-3">
                                    Preview Foto Baru
                                </p>

                                <img
                                    id="imagePreview"
                                    src=""
                                    alt="Preview foto baru"
                                    class="photo-preview"
                                >

                                <div class="mt-3">

                                    <button
                                        type="button"
                                        id="removePreview"
                                        class="btn btn-outline-danger btn-sm">

                                        <i class="bi bi-x-circle me-1"></i>
                                        Batalkan Foto Baru

                                    </button>

                                </div>

                            </div>

                        </div>

                        <hr class="my-4">

                        <!-- Tombol aksi -->
                        <div class="d-flex flex-wrap
                                    justify-content-end gap-2">

                            <a href="{{ route('tickets.index') }}"
                               class="btn btn-outline-secondary px-4 py-2">

                                <i class="bi bi-x-circle me-1"></i>
                                Batal

                            </a>

                            <button
                                type="submit"
                                class="btn btn-primary px-4 py-2">

                                <i class="bi bi-save me-1"></i>
                                Simpan Perubahan

                            </button>

                        </div>

                    </form>

                </div>

            </div>

            <!-- Footer -->
            <footer class="text-center text-muted small mt-5">

                &copy; {{ date('Y') }} HunianHub.
                Sistem Informasi Pengelolaan Hunian.

            </footer>

        </div>

    </div>

</main>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Preview foto -->
<script>

    const photoInput = document.getElementById('foto_bukti');
    const previewContainer = document.getElementById('previewContainer');
    const imagePreview = document.getElementById('imagePreview');
    const removePreview = document.getElementById('removePreview');

    let previewUrl = null;

    function clearPreview() {

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        imagePreview.removeAttribute('src');

        previewContainer.classList.add('d-none');
    }

    photoInput.addEventListener('change', function () {

        clearPreview();

        const file = this.files[0];

        if (!file) {
            return;
        }

        if (!file.type.startsWith('image/')) {

            alert('Silakan pilih file gambar.');

            this.value = '';

            return;
        }

        previewUrl = URL.createObjectURL(file);

        imagePreview.src = previewUrl;

        previewContainer.classList.remove('d-none');

    });

    removePreview.addEventListener('click', function () {

        photoInput.value = '';

        clearPreview();

    });

</script>

</body>
</html>
