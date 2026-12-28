@props(['ticket'])

@if (count($ticket->foto_tambahan ?? []) > 0)

    <div class="border-top mt-3 pt-3">
        <h6 class="fw-semibold">Foto tambahan ({{ count($ticket->foto_tambahan) }})</h6>

        <div class="row g-3">
            @foreach ($ticket->foto_tambahan as $index => $path)
                <div class="col-6">
                    <a class="ticket-zoom"
                       data-ticket-zoom
                       href="{{ route('tickets.photo', ['ticket' => $ticket, 'tambahan' => $index]) }}"
                       aria-label="Perbesar foto tambahan {{ $loop->iteration }}">
                        <img
                            src="{{ route('tickets.photo', ['ticket' => $ticket, 'tambahan' => $index]) }}"
                            alt="Foto bukti tambahan {{ $loop->iteration }}"
                            loading="lazy"
                        >
                        <span><i class="bi bi-arrows-fullscreen me-1"></i>Perbesar</span>
                    </a>

                    <a class="btn btn-sm btn-outline-dark mt-2"
                       href="{{ route('tickets.download', ['ticket' => $ticket, 'tambahan' => $index]) }}">
                        <i class="bi bi-download me-1"></i>
                        Unduh foto {{ $loop->iteration + 1 }}
                    </a>
                </div>
            @endforeach
        </div>
    </div>

@endif
