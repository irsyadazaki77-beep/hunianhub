@props(['value' => null])

@php
    $labels = \App\Support\TicketUrgency::OPTIONS;
    $valid = \App\Support\TicketUrgency::isValid($value);
    $color = match($value) {
        'rendah' => 'bg-light text-dark border',
        'sedang' => 'bg-info text-dark',
        'tinggi' => 'bg-warning text-dark',
        'darurat' => 'bg-danger text-white',
        default => 'bg-light text-dark border',
    };
@endphp
<span class="badge {{ $color }} text-nowrap" title="Urgensi yang dilaporkan penghuni">
    <i class="bi bi-flag-fill me-1" aria-hidden="true"></i>Urgensi: {{ $valid ? $labels[$value] : 'Belum ditentukan' }}
</span>
