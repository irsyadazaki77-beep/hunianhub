@props(['userId', 'oldInput' => false, 'completed' => false])

@if ($completed)
    <span hidden data-ticket-draft-completed="{{ $userId }}"></span>
@else
    <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"
         data-ticket-draft-panel="{{ $userId }}"
         data-ticket-draft-old="{{ $oldInput ? '1' : '0' }}">

        <div>
            <div class="small fw-semibold" data-ticket-draft-status role="status" aria-live="polite">
                Draft akan tersimpan otomatis saat Anda mengisi formulir.
            </div>
            <div class="small text-muted">
                Judul, kategori, urgensi, dan deskripsi tersimpan hingga 7 hari di browser ini.
                Jangan cantumkan informasi pribadi yang tidak perlu.
                Foto bukti harus dipilih kembali setelah membuka ulang formulir.
            </div>
        </div>

        <button type="button" class="btn btn-sm btn-outline-secondary"
                data-ticket-draft-clear>
            Hapus draft
        </button>

    </div>
@endif

@once
    @push('scripts')
        <script src="{{ asset('js/ticket-draft.js') }}" defer></script>
    @endpush
@endonce
