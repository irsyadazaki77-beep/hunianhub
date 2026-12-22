@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tiket-laporan.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/tiket-laporan.js') }}" defer></script>
@endpush

<dialog id="ticket-lightbox" aria-label="Foto bukti kerusakan">
    <form method="dialog" class="text-end">
        <button type="submit" class="btn btn-light rounded-pill px-3" autofocus>
            <i class="bi bi-x-lg me-1"></i>Tutup
        </button>
    </form>
    <img alt="Foto bukti kerusakan dalam ukuran besar">
</dialog>
