@props(['ticket' => null])

<div class="border-top mt-3 pt-3" data-ticket-extra-input>

    <label for="foto_tambahan" class="form-label fw-semibold">
        Foto tambahan (opsional)
    </label>

    <input
        type="file"
        class="form-control @if($errors->has('foto_tambahan') || $errors->has('foto_tambahan.*')) is-invalid @endif"
        id="foto_tambahan"
        name="foto_tambahan[]"
        accept=".jpg,.jpeg,.png,.webp"
        multiple
        aria-describedby="ticket-extra-hint ticket-extra-error"
    >

    <div id="ticket-extra-hint" class="small text-muted mt-2">
        Pilih maksimal 4 foto tambahan, masing-masing hingga 2 MB,
        setelah memilih foto utama. Total maksimal 5 foto per tiket.
    </div>

    <div id="ticket-extra-error" class="small text-danger mt-1" role="alert">
        @error('foto_tambahan'){{ $message }}@enderror
        @foreach ($errors->get('foto_tambahan.*') as $messages)
            @foreach ($messages as $message)
                <div>{{ $message }}</div>
            @endforeach
        @endforeach
    </div>

    <div data-ticket-extra-preview class="row g-2 mt-1" aria-live="polite"></div>

    @if (count($ticket?->foto_tambahan ?? []) > 0)
        <p class="small text-muted mt-2">
            {{ count($ticket->foto_tambahan) }} foto tambahan tersimpan.
            Memilih foto baru akan mengganti semua foto tambahan lama setelah perubahan berhasil disimpan.
        </p>

        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="hapus_foto_tambahan"
                   id="hapus_foto_tambahan" value="1" @checked(old('hapus_foto_tambahan'))>
            <label class="form-check-label small" for="hapus_foto_tambahan">
                Hapus semua foto tambahan lama (foto utama tetap ada)
            </label>
        </div>
    @endif

</div>

@once
    @push('scripts')
        <script src="{{ asset('js/ticket-extra-photos.js') }}" defer></script>
    @endpush
@endonce
