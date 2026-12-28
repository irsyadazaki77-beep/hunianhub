<select name="urgensi" aria-label="Filter urgensi" class="form-select form-select-sm" style="width: auto;">
    <option value="">Semua Urgensi</option>
    @foreach (\App\Support\TicketUrgency::OPTIONS as $value => $label)
        <option value="{{ $value }}" @selected(request('urgensi') === $value)>{{ $label }}</option>
    @endforeach
</select>
