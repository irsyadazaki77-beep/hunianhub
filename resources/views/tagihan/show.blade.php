@extends('tagihan.layouts.app')

@section('title', 'Detail Tagihan — ' . $tagihan->unit->nama_unit)

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-bold mb-1">Detail Tagihan #{{ str_pad((string) $tagihan->id, 4, '0', STR_PAD_LEFT) }}</h4>
            <p class="text-muted small mb-0">{{ $tagihan->unit->nama_unit }} • Periode {{ $tagihan->periode }}</p>
        </div>
        <div class="d-flex gap-2">
            @if ($tagihan->status === 'lunas')
                <a href="{{ route('tagihan.kuitansi-pdf', $tagihan) }}" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Cetak Kuitansi PDF
                </a>
            @endif
            <a href="{{ route('tagihan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
            </a>
        </div>
    </div>

    <div class="row g-4">
        {{-- Kolom Kiri: Info Tagihan & Preview Bukti --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-info-circle text-primary me-1"></i> Informasi Tagihan
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th class="text-muted" style="width: 38%;">Unit / Kamar</th>
                            <td class="fw-semibold">{{ $tagihan->unit->nama_unit }} ({{ ucfirst($tagihan->unit->tipe) }})</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Nama Penghuni</th>
                            <td>{{ $tagihan->user->name }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">No. HP</th>
                            <td>{{ $tagihan->user->no_hp ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Periode</th>
                            <td>{{ $tagihan->periode }}</td>
                        </tr>
                        <tr>
                            <th class="text-muted">Nominal Tagihan</th>
                            <td class="fs-5 fw-bold text-primary">
                                Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Status</th>
                            <td>
                                @if ($tagihan->status === 'lunas')
                                    <span class="badge bg-success">Lunas</span>
                                @elseif ($tagihan->status === 'menunggu_verifikasi')
                                    <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
                                @else
                                    <span class="badge bg-danger">Belum Bayar</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th class="text-muted">Tanggal Verifikasi / Bayar</th>
                            <td>{{ $tagihan->tanggal_bayar ? $tagihan->tanggal_bayar->format('d M Y, H:i') : '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            {{-- Preview Bukti Transfer --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-3">
                    <i class="bi bi-file-earmark-image text-primary me-1"></i> Bukti Transfer
                </div>
                <div class="card-body text-center">
                    @if ($tagihan->bukti_bayar)
                        @php
                            $buktiUrl = asset('storage/' . $tagihan->bukti_bayar);
                            $isPdf = str_ends_with(strtolower($tagihan->bukti_bayar), '.pdf');
                        @endphp

                        @if ($isPdf)
                            <div class="py-4">
                                <i class="bi bi-file-earmark-pdf text-danger" style="font-size: 3rem;"></i>
                                <p class="mt-2 mb-3 text-muted small">Bukti bayar berformat PDF</p>
                                <a href="{{ $buktiUrl }}" target="_blank" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Buka File PDF
                                </a>
                            </div>
                        @else
                            <img src="{{ $buktiUrl }}" alt="Bukti Transfer"
                                 class="img-fluid rounded border mb-3" style="max-height: 360px;">
                            <div>
                                <a href="{{ $buktiUrl }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-zoom-in me-1"></i> Lihat Ukuran Penuh
                                </a>
                            </div>
                        @endif
                    @else
                        <div class="py-4 text-muted">
                            <i class="bi bi-image fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada bukti transfer yang diunggah.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Panel Aksi --}}
        <div class="col-lg-5">
            {{-- Panel Upload Bukti untuk Penghuni Pemilik --}}
            @if (! $isAdmin && (int) $tagihan->user_id === (int) auth()->id() && $tagihan->status !== 'lunas')
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="bi bi-cloud-upload text-primary me-1"></i> Upload Bukti Transfer
                    </div>
                    <div class="card-body">
                        @if ($tagihan->status === 'menunggu_verifikasi')
                            <div class="alert alert-warning small">
                                <i class="bi bi-hourglass-split me-1"></i>
                                Bukti pembayaran sudah dikirim dan sedang menunggu verifikasi Admin. Anda dapat mengunggah ulang jika ingin mengganti file.
                            </div>
                        @endif

                        <form action="{{ route('tagihan.upload-bukti', $tagihan) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label for="bukti_bayar" class="form-label fw-semibold small">
                                    Pilih File Bukti (JPG, PNG, WEBP, PDF — maks. 2 MB)
                                </label>
                                <input type="file" name="bukti_bayar" id="bukti_bayar"
                                       accept=".jpg,.jpeg,.png,.webp,.pdf"
                                       class="form-control @error('bukti_bayar') is-invalid @enderror" required>
                                @error('bukti_bayar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div id="preview-bukti-wrapper" class="d-none mb-3 p-2 border rounded bg-light text-center">
                                <div class="small text-muted mb-2">Pratinjau file terpilih:</div>
                                <img id="preview-bukti-img" src="" alt="Preview Bukti Transfer"
                                     class="img-fluid rounded d-none mx-auto" style="max-height: 220px;">
                                <div id="preview-bukti-pdf" class="d-none py-2 text-danger small fw-semibold">
                                    <i class="bi bi-file-earmark-pdf fs-4 d-block mb-1"></i>
                                    <span id="preview-bukti-filename"></span>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-upload me-1"></i> Kirim Bukti Pembayaran
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Panel Verifikasi untuk Admin --}}
            @if ($isAdmin)
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold py-3">
                        <i class="bi bi-shield-check text-primary me-1"></i> Aksi Admin / Pengelola
                    </div>
                    <div class="card-body d-grid gap-2">
                        @if ($tagihan->status !== 'lunas')
                            <form action="{{ route('tagihan.verifikasi', $tagihan) }}" method="POST"
                                  class="form-confirm"
                                  data-title="Verifikasi Pembayaran?"
                                  data-text="Status tagihan {{ $tagihan->unit->nama_unit }} akan diubah menjadi Lunas."
                                  data-icon="question"
                                  data-confirm-color="#198754"
                                  data-confirm-text="Ya, Verifikasi Lunas">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success w-100">
                                    <i class="bi bi-check-circle me-1"></i> Verifikasi & Tandai Lunas
                                </button>
                            </form>
                        @endif

                        @if ($tagihan->status === 'menunggu_verifikasi')
                            <form action="{{ route('tagihan.tolak', $tagihan) }}" method="POST"
                                  class="form-confirm"
                                  data-title="Tolak Bukti Bayar?"
                                  data-text="Bukti transfer akan dihapus dan status dikembalikan ke Belum Bayar."
                                  data-icon="warning"
                                  data-confirm-color="#dc3545"
                                  data-confirm-text="Ya, Tolak Bukti">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-x-circle me-1"></i> Tolak Bukti Bayar
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('tagihan.edit', $tagihan) }}" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-pencil-square me-1"></i> Edit Data Tagihan
                        </a>
                    </div>
                </div>
            @endif

            {{-- Status Lunas & Tombol Cetak Kuitansi PDF --}}
            @if ($tagihan->status === 'lunas')
                <div class="card border-success border-opacity-25 bg-success-subtle shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold text-success mb-1">
                            <i class="bi bi-patch-check-fill me-1"></i> Pembayaran Lunas
                        </h6>
                        <p class="small text-success-emphasis mb-3">
                            Tagihan ini telah terverifikasi lunas pada {{ $tagihan->tanggal_bayar?->format('d M Y, H:i') ?? '-' }}.
                        </p>
                        <div class="d-grid gap-2">
                            <a href="{{ route('tagihan.kuitansi-pdf', $tagihan) }}" class="btn btn-success btn-sm">
                                <i class="bi bi-download me-1"></i> Download Kuitansi PDF
                            </a>
                            <a href="{{ route('tagihan.kuitansi-pdf', [$tagihan, 'preview' => 1]) }}"
                               target="_blank" class="btn btn-outline-success btn-sm bg-white">
                                <i class="bi bi-eye me-1"></i> Preview Kuitansi di Browser
                            </a>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('bukti_bayar')?.addEventListener('change', function (e) {
        const file = e.target.files?.[0];
        const wrapper = document.getElementById('preview-bukti-wrapper');
        const img = document.getElementById('preview-bukti-img');
        const pdfBox = document.getElementById('preview-bukti-pdf');
        const filenameEl = document.getElementById('preview-bukti-filename');

        if (!file) {
            wrapper.classList.add('d-none');
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({
                icon: 'warning',
                title: 'Ukuran File Terlalu Besar',
                text: 'Ukuran file maksimal 2 MB. Silakan pilih file yang lebih kecil.'
            });
            e.target.value = '';
            wrapper.classList.add('d-none');
            return;
        }

        wrapper.classList.remove('d-none');

        if (file.type === 'application/pdf') {
            img.classList.add('d-none');
            pdfBox.classList.remove('d-none');
            filenameEl.textContent = file.name;
        } else if (file.type.startsWith('image/')) {
            pdfBox.classList.add('d-none');
            const reader = new FileReader();
            reader.onload = function (evt) {
                img.src = evt.target.result;
                img.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        }
    });
</script>
@endpush