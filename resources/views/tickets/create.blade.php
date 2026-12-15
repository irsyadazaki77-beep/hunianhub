<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buat Laporan | HunianHub</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .report-card {
            max-width: 800px;
            margin: 40px auto;
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.06);
        }

        .form-label {
            font-weight: 600;
        }

        .photo-preview {
            max-width: 100%;
            max-height: 250px;
            object-fit: contain;
            border-radius: 10px;
            display: none;
        }

        .required {
            color: #dc3545;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-bold"
           href="{{ route('tickets.index') }}">
            HunianHub
        </a>

        <span class="navbar-text text-white">
            {{ auth()->user()->name }}
        </span>
    </div>
</nav>

<div class="container">

    <div class="card report-card">

        <div class="card-body p-4 p-md-5">

            <a href="{{ route('tickets.index') }}"
               class="text-decoration-none">
                &larr; Kembali ke daftar laporan
            </a>

            <h2 class="fw-bold mt-4">
                Buat Laporan Baru
            </h2>

            <p class="text-muted mb-4">
                Sampaikan kendala atau permasalahan
                yang terjadi pada hunian Anda.
            </p>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Periksa kembali data laporan.</strong>

                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('tickets.store') }}"
                  method="POST"
                  enctype="multipart/form-data">

                @csrf

                <div class="mb-3">

                    <label for="judul" class="form-label">
                        Judul Laporan
                        <span class="required">*</span>
                    </label>

                    <input type="text"
                           id="judul"
                           name="judul"
                           class="form-control @error('judul') is-invalid @enderror"
                           value="{{ old('judul') }}"
                           placeholder="Contoh: Keran kamar mandi bocor"
                           maxlength="255"
                           required>

                    @error('judul')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="mb-3">

                    <label for="kategori" class="form-label">
                        Kategori
                        <span class="required">*</span>
                    </label>

                    <select id="kategori"
                            name="kategori"
                            class="form-select @error('kategori') is-invalid @enderror"
                            required>

                        <option value="">
                            Pilih kategori laporan
                        </option>

                        @foreach ([
                            'air' => 'Air',
                            'listrik' => 'Listrik',
                            'wifi' => 'WiFi',
                            'kebersihan' => 'Kebersihan',
                            'lainnya' => 'Lainnya'
                        ] as $value => $label)

                            <option value="{{ $value }}"
                                @selected(old('kategori') === $value)>
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>

                    @error('kategori')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="mb-3">

                    <label for="deskripsi" class="form-label">
                        Deskripsi Permasalahan
                        <span class="required">*</span>
                    </label>

                    <textarea id="deskripsi"
                              name="deskripsi"
                              rows="5"
                              class="form-control @error('deskripsi') is-invalid @enderror"
                              placeholder="Jelaskan permasalahan secara lengkap..."
                              required>{{ old('deskripsi') }}</textarea>

                    @error('deskripsi')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                <div class="mb-4">

                    <label for="foto_bukti" class="form-label">
                        Foto Bukti
                    </label>

                    <input type="file"
                           id="foto_bukti"
                           name="foto_bukti"
                           class="form-control @error('foto_bukti') is-invalid @enderror"
                           accept="image/jpeg,image/png,image/webp">

                    <div class="form-text">
                        Opsional. Unggah foto kondisi permasalahan.
                    </div>

                    @error('foto_bukti')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <img id="preview"
                         class="photo-preview mt-3"
                         alt="Preview foto bukti">

                </div>

                <div class="alert alert-light border">
                    Laporan baru akan memiliki status
                    <strong>Pending</strong> hingga ditangani
                    oleh pengelola hunian.
                </div>

                <div class="d-flex justify-content-end gap-2">

                    <a href="{{ route('tickets.index') }}"
                       class="btn btn-outline-secondary">
                        Batal
                    </a>

                    <button type="submit"
                            class="btn btn-primary px-4">
                        Kirim Laporan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
    const inputFoto = document.getElementById('foto_bukti');
    const preview = document.getElementById('preview');

    let previewUrl = null;

    inputFoto.addEventListener('change', function () {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        const file = this.files[0];

        if (file && file.type.startsWith('image/')) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.style.display = 'block';
        } else {
            preview.removeAttribute('src');
            preview.style.display = 'none';
        }
    });
</script>

</body>
</html>
