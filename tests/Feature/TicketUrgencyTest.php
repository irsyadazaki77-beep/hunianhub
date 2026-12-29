<?php

namespace Tests\Feature;

use App\Models\TiketLaporan;
use App\Support\TicketUrgency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TicketUrgencyTest extends TestCase
{
    public function test_all_four_urgency_levels_are_valid(): void
    {
        foreach (['rendah', 'sedang', 'tinggi', 'darurat'] as $level) {
            $request = Request::create('/tickets', 'POST', ['urgensi' => $level]);
            $this->assertSame(['urgensi' => $level], TicketUrgency::validated($request));
        }
    }

    public function test_older_clients_can_omit_urgency(): void
    {
        $this->assertSame([], TicketUrgency::validated(Request::create('/tickets', 'POST')));
        $this->assertSame('sedang', TicketUrgency::DEFAULT);
    }

    public function test_unknown_urgency_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        TicketUrgency::validated(Request::create('/tickets', 'POST', ['urgensi' => 'super']));
    }

    public function test_array_urgency_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        TicketUrgency::validated(Request::create('/tickets', 'POST', ['urgensi' => ['darurat']]));
    }

    public function test_empty_urgency_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        TicketUrgency::validated(Request::create('/tickets', 'POST', ['urgensi' => '']));
    }

    public function test_model_accepts_urgency_without_losing_existing_fields(): void
    {
        $ticket = new TiketLaporan(['urgensi' => 'tinggi', 'foto_tambahan' => ['a.png'], 'status' => 'pending']);
        $this->assertSame('tinggi', $ticket->urgensi);
        $this->assertSame(['a.png'], $ticket->foto_tambahan);
        $this->assertSame('pending', $ticket->status);
    }

    public function test_badge_displays_urgency_label(): void
    {
        $html = Blade::render('<x-ticket-urgency-badge value="darurat" />');
        $this->assertStringContainsString('Urgensi: Darurat', $html);
        $this->assertStringContainsString('bg-danger', $html);
    }
}
