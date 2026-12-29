@extends('layouts.dashboard')

@section('title', 'Tiket Laporan')
@section('page_title', 'Tiket Laporan Kerusakan')

@section('content')

{{-- Menghapus draft setelah laporan berhasil dibuat --}}
@if (session('ticket_draft_created') && auth()->user()->role === 'penghuni')
    <x-ticket-draft
        :user-id="auth()->id()"
        :completed="true"
    />
@endif

{{-- Peringatan untuk penghuni yang belum memiliki unit --}}
@if (Auth::user()->role === 'penghuni' && ! Auth::user()->unit_id)
    <div class="alert alert-info">
        Akun kamu belum terhubung ke unit.
        Hubungi pengelola agar bisa membuat laporan.
    </div>
@endif

<div class="saas-card overflow-hidden">

    {{-- Header daftar laporan --}}
    <div class="px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">

        <div>
            <h6 class="fw-bold mb-0">
                Daftar Tiket Laporan
            </h6>

            <div class="text-muted small">
                Pantau laporan kendala fasilitas di lingkungan hunian.
            </div>
        </div>

        {{-- Pencarian dan filter --}}
        <form
            method="GET"
            action="{{ route('tickets.index') }}"
            class="d-flex flex-wrap align-items-center gap-2"
        >

            {{-- Pencarian judul laporan --}}
            <input
                type="text"
                name="q"
                value="{{ request('q') }}"
                class="form-control form-control-sm"
                style="width: 190px;"
                placeholder="Cari judul laporan..."
                aria-label="Cari judul laporan"
            >

            {{-- Filter status --}}
            <select
                name="status"
                class="form-select form-select-sm"
                style="width: auto;"
                aria-label="Filter status"
            >

                <option value="">
                    Semua Status
                </option>

                <option
                    value="pending"
                    @selected(request('status') === 'pending')
                >
                    Pending
                </option>

                <option
                    value="proses"
                    @selected(request('status') === 'proses')
                >
                    Diproses
                </option>

                <option
                    value="selesai"
                    @selected(request('status') === 'selesai')
                >
                    Selesai
                </option>

            </select>

            {{-- Filter kategori --}}
            <select
                name="kategori"
                class="form-select form-select-sm"
                style="width: auto;"
                aria-label="Filter kategori"
            >

                <option value="">
                    Semua Kategori
                </option>

                @foreach ([
                    'air' => 'Air',
                    'listrik' => 'Listrik',
                    'wifi' => 'Wi-Fi',
                    'kebersihan' => 'Kebersihan',
                    'lainnya' => 'Lainnya'
                ] as $val => $label)

                    <option
                        value="{{ $val }}"
                        @selected(request('kategori') === $val)
                    >
                        {{ $label }}
                    </option>

                @endforeach

            </select>

            {{-- FITUR 04: Filter tingkat urgensi --}}
            <x-ticket-urgency-filter />

            {{-- Tombol filter --}}
            <button
                type="submit"
                class="btn btn-primary btn-sm"
            >
                <i class="bi bi-funnel me-1"></i>
                Filter
            </button>

            {{-- Reset seluruh filter --}}
            @if (
                request()->filled('q')
                || request()->filled('status')
                || request()->filled('kategori')
                || request()->filled('urgensi')
            )

                <a
                    href="{{ route('tickets.index') }}"
                    class="btn btn-light border btn-sm"
                >
                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Reset
                </a>

            @endif

        </form>

    </div>

    {{-- Tabel daftar tiket laporan --}}
    <div class="table-responsive">

        <table class="table table-hover align-middle mb-0">

            <thead class="table-light small text-muted text-uppercase">

                <tr>

                    {{-- Nomor tiket otomatis --}}
                    <th class="ps-3 text-nowrap">
                        Nomor Tiket
                    </th>

                    <th style="min-width: 190px;">
                        Judul Laporan
                    </th>

                    <th>
                        Unit
                    </th>

                    {{-- Kolom pelapor khusus admin --}}
                    @if (Auth::user()->role === 'admin')
                        <th>Pelapor</th>
                    @endif

                    <th>Kategori</th>

                    <th>Status</th>

                    <th>Tanggal</th>

                    <th class="text-end pe-3">
                        Aksi
                    </th>

                </tr>

            </thead>

            <tbody>

                @forelse ($tickets as $ticket)

                    <tr>

                        {{-- FITUR 01: Nomor tiket otomatis --}}
                        <td class="ps-3 fw-semibold tabular-nums text-nowrap">

                            <x-ticket-number
                                :ticket="$ticket"
                                class="small"
                            />

                        </td>

                        {{-- Judul laporan dan tingkat urgensi --}}
                        <td class="fw-medium">

                            <div class="text-break">
                                {{ $ticket->judul }}
                            </div>

                            {{-- FITUR 04: Badge tingkat urgensi --}}
                            <div class="mt-2">

                                <x-ticket-urgency-badge
                                    :value="$ticket->urgensi"
                                />

                            </div>

                        </td>

                        {{-- Unit hunian --}}
                        <td class="text-nowrap small">

                            {{ $ticket->unit->nama_unit ?? '-' }}

                        </td>

                        {{-- Nama pelapor khusus admin --}}
                        @if (Auth::user()->role === 'admin')

                            <td class="text-muted small">

                                {{ $ticket->user->name ?? '-' }}

                            </td>

                        @endif

                        {{-- Kategori laporan --}}
                        <td class="text-nowrap">

                            <span class="badge bg-light text-dark border text-uppercase">

                                {{ $ticket->kategori }}

                            </span>

                        </td>

                        {{-- Status laporan --}}
                        <td class="text-nowrap">

                            @php
                                $pillClass = match ($ticket->status) {
                                    'pending' => 'status-pill-warning',
                                    'proses' => 'status-pill-info',
                                    'selesai' => 'status-pill-success',
                                    default => 'status-pill-info',
                                };
                            @endphp

                            <span class="status-pill {{ $pillClass }}">

                                <span class="dot"></span>

                                {{ ucfirst($ticket->status) }}

                            </span>

                        </td>

                        {{-- Tanggal laporan --}}
                        <td class="text-muted small text-nowrap">

                            {{ $ticket->created_at?->format('d M Y') }}

                        </td>

                        {{-- Tombol aksi --}}
                        <td class="text-end pe-3 text-nowrap">

                            <div class="d-inline-flex gap-1">

                                {{-- Detail laporan --}}
                                <a
                                    href="{{ route('tickets.show', $ticket) }}"
                                    class="btn btn-light border btn-sm"
                                    title="Detail"
                                    aria-label="Detail laporan"
                                >

                                    <i class="bi bi-eye"></i>

                                </a>

                                {{-- Edit dan hapus khusus pemilik tiket pending --}}
                                @if (
                                    Auth::user()->role === 'penghuni'
                                    && (int) $ticket->user_id === (int) Auth::id()
                                    && $ticket->status === 'pending'
                                    && ! $ticket->riwayat_penanganans_exists
                                )

                                    {{-- Edit laporan --}}
                                    <a
                                        href="{{ route('tickets.edit', $ticket) }}"
                                        class="btn btn-light border btn-sm"
                                        title="Edit"
                                        aria-label="Edit laporan"
                                    >

                                        <i class="bi bi-pencil"></i>

                                    </a>

                                    {{-- Hapus laporan --}}
                                    <form
                                        action="{{ route('tickets.destroy', $ticket) }}"
                                        method="POST"
                                        class="d-inline delete-ticket-form"
                                    >

                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="button"
                                            class="btn btn-outline-danger btn-sm btn-delete-ticket"
                                            data-title="{{ $ticket->judul }}"
                                            title="Hapus"
                                            aria-label="Hapus laporan"
                                        >

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>

                                @endif

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td
                            colspan="{{ Auth::user()->role === 'admin' ? 8 : 7 }}"
                            class="text-center text-muted py-5"
                        >

                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>

                            @if (
                                request()->filled('q')
                                || request()->filled('status')
                                || request()->filled('kategori')
                                || request()->filled('urgensi')
                            )

                                <div class="fw-semibold mb-1">
                                    Tidak ada laporan yang ditemukan.
                                </div>

                                <div class="small mb-3">
                                    Coba gunakan kata kunci atau filter lainnya.
                                </div>

                                <a
                                    href="{{ route('tickets.index') }}"
                                    class="btn btn-light border btn-sm"
                                >
                                    Reset Filter
                                </a>

                            @else

                                Belum ada tiket laporan yang tercatat.

                            @endif

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Pagination --}}
    @if ($tickets->hasPages())

        <div class="px-4 py-3 border-top">

            {{ $tickets->withQueryString()->links() }}

        </div>

    @endif

</div>

@endsection

@push('scripts')

<script>

    document.querySelectorAll('.btn-delete-ticket').forEach(btn => {

        btn.addEventListener('click', function () {

            const form = this.closest('.delete-ticket-form');
            const title = this.dataset.title;

            Swal.fire({

                title: 'Hapus Laporan?',

                text: `Laporan "${title}" akan dihapus permanen.`,

                icon: 'warning',

                showCancelButton: true,

                confirmButtonColor: '#dc3545',

                cancelButtonText: 'Batal',

                confirmButtonText: 'Ya, Hapus'

            }).then((result) => {

                if (result.isConfirmed) {

                    form.submit();

                }

            });

        });

    });

</script>

@endpush