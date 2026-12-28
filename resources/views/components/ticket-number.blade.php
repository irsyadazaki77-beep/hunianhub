@props(['ticket'])

<span {{ $attributes->merge(['class' => 'font-monospace']) }}>
    {{ $ticket->nomor_tiket ?? '—' }}
</span>
