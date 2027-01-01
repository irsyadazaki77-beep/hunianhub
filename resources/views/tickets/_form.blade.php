@include('tickets._photo_viewer')

@php
    $editing = $ticket !== null;
    $unit = $editing ? $ticket->unit : auth()->user()->unit;
    $savedPhoto = $ticket?->foto_bukti
        ? route('tickets.photo', $ticket)
        : null;
@endphp

<div class="ticket-editor">

    <a href="{{ route('tickets.index') }}" class="ticket-back">
        <i class="bi bi-arrow-left"></i> Kembali ke daftar tiket
    </a>

    <form
        id="ticket-form"
        class="saas-card"
        method="POST"
        enctype="multipart/form-data"
        action="{{ $editing ? route('tickets.update', $ticket) : route('tickets.store') }}"
        @if (! $editing) data-ticket-draft-form @endif
    >

        @csrf

        @if ($editing)
            @method('PUT')
        @endif

        <div class="ticket-heading">

            <div>

                <h1 class="h4 fw-bold mb-1">
                    {{ $editing
                        ? 'Edit laporan '.($ticket->nomor_tiket ?? '-')
                        : 'Laporkan kerusakan'
                    }}
                </h1>

                <p class="small text-muted mb-0">
                    {{ $editing
                        ? 'Periksa kembali detail laporan sebelum menyimpan perubahan.'
                        : 'Jelaskan kendala agar pengelola dapat menentukan perbaikan yang tepat.'
                    }}
                </p>

            </div>

            <span class="ticket-unit">
                <i class="bi bi-door-open"></i>
                {{ $unit?->nama_unit ?? 'Unit belum tersedia' }}
            </span>

        </div>

        {{-- Auto-save draft hanya pada halaman pembuatan laporan --}}
        @if (! $editing)

            <div class="px-3 px-md-4 pt-3">

                <x-ticket-duplicate-warning />

                <x-ticket-draft
                    :user-id="auth()->id()"
                    :old-input="session()->hasOldInput() || request()->hasAny(['judul', 'kategori', 'deskripsi'])"
                />

            </div>

        @endif

        <div class="ticket-columns">

            {{-- Informasi detail kerusakan --}}
            <section aria-labelledby="ticket-details-title">

                <h2 id="ticket-details-title">
                    <i class="bi bi-clipboard2-check"></i>
                    Detail kendala
                </h2>

                {{-- Judul laporan --}}
                <div class="mb-3">

                    <label for="judul" class="form-label">
                        Judul kendala
                    </label>

                    <input
                        id="judul"
                        name="judul"
                        class="form-control @error('judul') is-invalid @enderror"
                        value="{{ old('judul', $ticket?->judul ?? request('judul')) }}"
                        maxlength="255"
                        placeholder="Misalnya, keran kamar mandi bocor"
                        required
                    >

                    @error('judul')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                {{-- Kategori kerusakan --}}
                <div class="mb-3">

                    <label for="kategori" class="form-label">
                        Kategori
                    </label>

                    <select
                        id="kategori"
                        name="kategori"
                        class="form-select @error('kategori') is-invalid @enderror"
                        required
                    >

                        <option value="">Pilih kategori</option>

                        @foreach ([
                            'air' => 'Air',
                            'listrik' => 'Listrik',
                            'wifi' => 'Wi-Fi',
                            'kebersihan' => 'Kebersihan',
                            'lainnya' => 'Lainnya'
                        ] as $val => $label)

                            <option
                                value="{{ $val }}"
                                @selected(old('kategori', $ticket?->kategori ?? request('kategori')) === $val)
                            >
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

                <x-ticket-urgency-input :ticket="$ticket" />

                {{-- Deskripsi dan penghitung karakter --}}
                <div class="d-flex align-items-baseline justify-content-between">

                    <label class="form-label" for="deskripsi">
                        Deskripsi
                    </label>

                    <span
                        id="ticket-count"
                        class="small text-muted tabular-nums"
                        hidden
                    ></span>

                </div>

                <textarea
                    class="form-control @error('deskripsi') is-invalid @enderror"
                    rows="5"
                    id="deskripsi"
                    name="deskripsi"
                    maxlength="5000"
                    required
                    aria-describedby="ticket-count"
                    placeholder="Di mana letak kerusakannya? Sejak kapan kendala ini terjadi?"
                >{{ old('deskripsi', $ticket?->deskripsi ?? request('deskripsi')) }}</textarea>

                @error('deskripsi')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror

            </section>

            {{-- Upload foto bukti --}}
            <section aria-labelledby="ticket-photo-title">

                <h2 id="ticket-photo-title">
                    <i class="bi bi-camera"></i>
                    Foto utama <small>Opsional</small>
                </h2>

                <div id="ticket-drop">

                    <input
                        type="file"
                        class="form-control"
                        id="foto_bukti"
                        name="foto_bukti"
                        accept=".jpg,.jpeg,.png,.webp"
                        aria-label="Pilih foto bukti"
                        aria-describedby="ticket-hint ticket-error"
                    >

                    {{-- Drag and drop foto --}}
                    <label for="foto_bukti" class="ticket-picker" hidden>

                        <svg
                            width="82"
                            height="70"
                            viewBox="0 0 82 70"
                            aria-hidden="true"
                        >
                            <rect x="8" y="12" width="51" height="41"
                                  rx="7" fill="#d6e7dd"
                                  transform="rotate(-13 33 33)"/>

                            <rect x="18" y="14" width="52" height="42"
                                  rx="7" fill="white"
                                  stroke="currentColor" stroke-width="2"/>

                            <circle cx="33" cy="27" r="4.5" fill="#e8b257"/>

                            <path d="M24 46l12-11 7 6 10-11 11 12v8H24z"
                                  fill="#97bda9"/>

                            <circle cx="65" cy="52" r="12"
                                    fill="currentColor"
                                    stroke="#f5faf7" stroke-width="3"/>

                            <path d="M65 47v10m-5-5h10"
                                  stroke="white"
                                  stroke-width="2"
                                  stroke-linecap="round"/>
                        </svg>

                        <strong>Seret foto ke sini</strong>

                        <span class="small text-muted">atau</span>

                        <span class="btn btn-primary btn-sm px-3 py-2">
                            <i class="bi bi-upload me-2"></i>
                            Pilih foto
                        </span>

                    </label>

                    {{-- Preview dan lightbox foto --}}
                    <div id="ticket-preview" @if (! $savedPhoto) hidden @endif>

                        <a
                            data-ticket-zoom
                            class="ticket-zoom"
                            @if ($savedPhoto) href="{{ $savedPhoto }}" @endif
                        >

                            <img
                                @if ($savedPhoto) src="{{ $savedPhoto }}" @endif
                                alt="Pratinjau foto bukti"
                            >

                            <span>
                                <i class="bi bi-arrows-fullscreen me-1"></i>
                                Perbesar
                            </span>

                        </a>

                        <div id="ticket-file" aria-live="polite">
                            {{ $savedPhoto ? 'Lihat foto saat ini' : '' }}
                        </div>

                        <div id="ticket-controls" class="flex-wrap gap-2" hidden>

                            <label
                                for="foto_bukti"
                                class="btn btn-sm btn-light border py-2 px-3"
                            >
                                <i class="bi bi-arrow-repeat me-1"></i>
                                Ganti foto
                            </label>

                            <button
                                id="ticket-clear"
                                type="button"
                                class="btn btn-sm btn-outline-danger py-2 px-3"
                                hidden
                            >

                                {{ $savedPhoto
                                    ? 'Batalkan penggantian'
                                    : 'Hapus pilihan'
                                }}

                            </button>

                        </div>

                    </div>

                </div>

                {{-- Validasi foto --}}
                <div
                    id="ticket-error"
                    role="alert"
                    class="small text-danger mt-2"
                >
                    @error('foto_bukti')
                        {{ $message }}
                    @enderror
                </div>

                <p id="ticket-hint" class="small text-muted mt-2 mb-0">
                    Satu foto utama JPG, PNG, atau WebP hingga 2 MB.
                </p>

                @if ($savedPhoto)

                    <p class="small text-muted mt-2 mb-0">
                        Foto lama tetap tersimpan hingga Anda
                        menyimpan penggantinya.
                    </p>

                @endif

                {{-- Multiple upload foto tambahan --}}
                <x-ticket-extra-photo-input :ticket="$ticket" />

            </section>

        </div>

        {{-- Tombol aksi --}}
        <div class="ticket-actions">

            <a
                href="{{ route('tickets.index') }}"
                class="btn btn-light border"
            >
                Batal
            </a>

            <button
                type="submit"
                class="btn btn-primary fw-semibold"
                data-busy="{{ $editing ? 'Menyimpan…' : 'Mengirim…' }}"
            >

                <i class="bi {{ $editing ? 'bi-check2' : 'bi-send' }} me-2"></i>

                {{ $editing ? 'Simpan Perubahan' : 'Kirim Laporan' }}

            </button>

        </div>

    </form>

</div>
