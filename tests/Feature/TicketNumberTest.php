<?php

namespace Tests\Feature;

use App\Models\TiketLaporan;
use Tests\TestCase;

class TicketNumberTest extends TestCase
{
    public function test_ticket_number_uses_creation_date_and_primary_key(): void
    {
        $ticket = new TiketLaporan;
        $ticket->forceFill([
            'id' => 7,
            'created_at' => '2026-12-28 10:00:00',
        ]);

        $this->assertSame('HH-20261228-0007', $ticket->nomor_tiket);
    }

    public function test_ticket_number_remains_the_same_when_ticket_is_edited(): void
    {
        $ticket = new TiketLaporan;
        $ticket->forceFill([
            'id' => 42,
            'created_at' => '2026-12-28 10:00:00',
        ]);

        $original = $ticket->nomor_tiket;

        $ticket->forceFill([
            'judul' => 'Keran bocor',
            'updated_at' => '2026-12-29 15:00:00',
        ]);

        $this->assertSame($original, $ticket->nomor_tiket);
    }

    public function test_ticket_numbers_are_distinct_and_long_ids_are_not_truncated(): void
    {
        $first = new TiketLaporan;
        $second = new TiketLaporan;

        $first->forceFill([
            'id' => 1,
            'created_at' => '2026-12-28 10:00:00',
        ]);

        $second->forceFill([
            'id' => 10001,
            'created_at' => '2026-12-28 10:00:00',
        ]);

        $this->assertSame('HH-20261228-0001', $first->nomor_tiket);
        $this->assertSame('HH-20261228-10001', $second->nomor_tiket);
        $this->assertNotSame($first->nomor_tiket, $second->nomor_tiket);
    }

    public function test_ticket_without_id_or_creation_date_has_no_reference_yet(): void
    {
        $ticket = new TiketLaporan;

        $this->assertNull($ticket->nomor_tiket);

        $ticket->forceFill(['id' => 1]);

        $this->assertNull($ticket->nomor_tiket);
    }

    public function test_ticket_number_component_displays_reference(): void
    {
        $ticket = new TiketLaporan;
        $ticket->forceFill([
            'id' => 8,
            'created_at' => '2026-12-28 10:00:00',
        ]);

        $this->blade('<x-ticket-number :ticket="$ticket" />', [
            'ticket' => $ticket,
        ])->assertSee('HH-20261228-0008');
    }
}
