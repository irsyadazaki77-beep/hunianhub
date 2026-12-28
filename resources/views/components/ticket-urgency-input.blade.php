@props(['ticket' => null])

<div class="mb-3">
    <label for="urgensi" class="form-label">Tingkat urgensi</label>
    <select id="urgensi" name="urgensi" class="form-select @error('urgensi') is-invalid @enderror"
            aria-describedby="urgensi-hint" required>
        @foreach (\App\Support\TicketUrgency::OPTIONS as $value => $label)
            <option value="{{ $value }}" @selected(old('urgensi', $ticket?->urgensi ?? \App\Support\TicketUrgency::DEFAULT) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('urgensi')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <div id="urgensi-hint" class="form-text">
        Rendah: gangguan kecil. Sedang: mengganggu aktivitas. Tinggi: perlu perhatian segera.
        Darurat: ada risiko keselamatan. Jika ada bahaya langsung, hubungi pengelola atau layanan darurat terkait; jangan hanya menunggu respons tiket.
    </div>
</div>
