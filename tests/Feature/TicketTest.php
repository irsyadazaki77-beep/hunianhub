<?php

namespace Tests\Feature;

use App\Models\RiwayatPenanganan;
use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $unit = Unit::create(['nama_unit' => 'Kamar Uji', 'status' => 'terisi']);
        $this->owner = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);
        // Dua akun di unit yang sama tetap tidak boleh membaca tiket satu sama lain.
        $this->other = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function fields(): array
    {
        return ['judul' => 'Lampu mati', 'kategori' => 'listrik', 'deskripsi' => 'Lampu kamar mati sejak pagi.'];
    }

    private function ticket(array $changes = []): TiketLaporan
    {
        return TiketLaporan::create($changes + $this->fields() + [
            'user_id' => $this->owner->id,
            'unit_id' => $this->owner->unit_id,
            'status' => 'pending',
        ]);
    }

    public function test_create_and_edit_share_the_photo_picker_and_description_limit(): void
    {
        $ticket = $this->ticket();
        $this->actingAs($this->owner);

        foreach ([route('tickets.create'), route('tickets.edit', $ticket)] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('enctype="multipart/form-data"', false)
                ->assertSee('maxlength="5000"', false)
                ->assertSee('id="ticket-count"', false)
                ->assertSee('id="ticket-drop"', false)
                ->assertSee('id="foto_bukti"', false)
                ->assertSee('id="ticket-lightbox"', false);
        }
    }

    public function test_invalid_replacement_keeps_the_saved_photo_and_form_values(): void
    {
        $path = 'tiket-laporan/asli.png';
        Storage::disk('local')->put($path, UploadedFile::fake()->image('asli.png')->get());
        $ticket = $this->ticket(['foto_bukti' => $path]);
        $editUrl = route('tickets.edit', $ticket);

        $this->actingAs($this->owner)->from($editUrl)
            ->put(route('tickets.update', $ticket), [
                'judul' => 'Lampu teras padam',
                'foto_bukti' => UploadedFile::fake()->image('besar.jpg')->size(2049),
            ] + $this->fields())
            ->assertRedirect($editUrl)
            ->assertSessionHasErrors(['foto_bukti' => 'Ukuran foto maksimal 2 MB.']);

        $this->get($editUrl)->assertOk()->assertSee('Lampu teras padam')
            ->assertSee(route('tickets.photo', $ticket));
        $this->assertSame($path, $ticket->refresh()->foto_bukti);
        $this->assertSame('Lampu mati', $ticket->judul);
        Storage::disk('local')->assertExists($path);
    }

    public function test_guest_must_log_in(): void
    {
        $ticket = $this->ticket();
        $this->get('/tickets')->assertRedirect(route('login'));
        $this->get(route('tickets.photo', $ticket))->assertRedirect(route('login'));
        $this->post('/tickets', $this->fields())->assertRedirect(route('login'));
    }

    public function test_resident_sees_only_own_tickets_and_admin_sees_all(): void
    {
        $this->ticket();
        $this->ticket(['user_id' => $this->other->id, 'judul' => 'Kran patah']);
        $this->actingAs($this->owner)->get('/tickets')->assertOk()
            ->assertSee('Lampu mati')->assertDontSee('Kran patah')->assertSee(route('tickets.create'));
        $this->actingAs($this->admin)->get('/tickets')->assertOk()
            ->assertSee('Lampu mati')->assertSee('Kran patah')->assertDontSee(route('tickets.create'));
    }

    public function test_account_without_unit_gets_guidance_instead_of_an_insert_error(): void
    {
        $user = User::factory()->create(['role' => 'penghuni', 'unit_id' => null]);
        $this->actingAs($user)->get('/tickets')->assertOk()->assertSee('Hubungi pengelola');
        $this->get('/tickets/create')->assertForbidden();
        $this->post('/tickets', $this->fields())->assertForbidden();
        $this->assertDatabaseCount('tiket_laporans', 0);
    }

    public function test_create_uses_logged_in_identity_unit_and_initial_status(): void
    {
        $this->actingAs($this->owner)->get('/tickets/create')->assertOk()->assertSee('Kamar Uji');
        $response = $this->post('/tickets', $this->fields() + [
            'unit_id' => 9999, 'user_id' => $this->other->id, 'status' => 'selesai',
        ]);
        $ticket = TiketLaporan::sole();
        $response->assertRedirect(route('tickets.index'))->assertSessionHas('success');
        $this->assertSame('pending', $ticket->status);
        $this->assertEquals($this->owner->id, $ticket->user_id);
        $this->assertEquals($this->owner->unit_id, $ticket->unit_id);
        $this->assertNull($ticket->foto_bukti);
        $this->get('/tickets')->assertOk()->assertSee(route('tickets.edit', $ticket))->assertSee('btn-delete-ticket');
        $this->get(route('tickets.photo', $ticket))->assertNotFound();
    }

    public function test_upload_view_download_replace_and_delete_photo(): void
    {
        $this->actingAs($this->owner)->post('/tickets', $this->fields() + [
            'foto_bukti' => UploadedFile::fake()->image('lampu.jpg'),
        ])->assertSessionHasNoErrors();
        $ticket = TiketLaporan::sole();
        $old = $ticket->foto_bukti;
        Storage::disk('local')->assertExists($old);
        $this->get(route('tickets.show', $ticket))->assertOk()->assertSee(route('tickets.download', $ticket));
        $this->get(route('tickets.photo', $ticket))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('tickets.download', $ticket))->assertDownload('bukti-tiket-'.$ticket->id.'.jpg');
        $this->get(route('tickets.edit', $ticket))->assertOk()->assertSee('Lihat foto saat ini');
        $this->put(route('tickets.update', $ticket), ['judul' => 'Lampu teras mati', 'status' => 'selesai'] + $this->fields())
            ->assertSessionHas('success');
        $this->assertSame($old, $ticket->refresh()->foto_bukti);
        $this->assertSame('pending', $ticket->status);
        $this->assertSame('Lampu teras mati', $ticket->judul);
        $this->put(route('tickets.update', $ticket), $this->fields() + [
            'foto_bukti' => UploadedFile::fake()->image('baru.png'),
        ])->assertSessionHas('success');
        $new = $ticket->refresh()->foto_bukti;
        Storage::disk('local')->assertMissing($old)->assertExists($new);
        $this->actingAs($this->admin)->get(route('tickets.photo', $ticket))->assertOk();
        $this->get(route('tickets.download', $ticket))->assertDownload();
        $this->actingAs($this->owner)->delete(route('tickets.destroy', $ticket))
            ->assertRedirect(route('tickets.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('tiket_laporans', ['id' => $ticket->id]);
        Storage::disk('local')->assertMissing($new);
    }

    public function test_other_residents_cannot_access_or_modify_a_ticket_even_by_direct_url(): void
    {
        $ticket = $this->ticket();
        $this->actingAs($this->other);
        foreach (['show', 'edit', 'photo', 'download'] as $action) {
            $this->get(route('tickets.'.$action, $ticket))->assertForbidden();
        }
        $this->put(route('tickets.update', $ticket), $this->fields())->assertForbidden();
        $this->delete(route('tickets.destroy', $ticket))->assertForbidden();
        $this->assertDatabaseCount('tiket_laporans', 1);
    }

    public function test_admin_can_read_but_cannot_submit_or_change_resident_reports(): void
    {
        $ticket = $this->ticket();
        $this->actingAs($this->admin)->get('/tickets')->assertOk()->assertDontSee(route('tickets.edit', $ticket));
        $this->get('/tickets/create')->assertForbidden();
        $this->post('/tickets', $this->fields())->assertForbidden();
        $this->put(route('tickets.update', $ticket), $this->fields())->assertForbidden();
        $this->delete(route('tickets.destroy', $ticket))->assertForbidden();
    }

    public function test_validation_rejects_bad_category_overlarge_files_and_non_images(): void
    {
        $this->actingAs($this->owner)->post('/tickets', ['kategori' => 'pintu'])
            ->assertSessionHasErrors(['judul', 'kategori', 'deskripsi']);
        foreach ([UploadedFile::fake()->create('nota.pdf', 20, 'application/pdf'),
            UploadedFile::fake()->createWithContent('salah.txt', UploadedFile::fake()->image('asli.jpg')->get()),
            UploadedFile::fake()->image('besar.jpg')->size(2049),
            UploadedFile::fake()->createWithContent('palsu.jpg', 'teks biasa')] as $file) {
            $this->post('/tickets', $this->fields() + ['foto_bukti' => $file])->assertSessionHasErrors('foto_bukti');
        }
        $this->assertDatabaseCount('tiket_laporans', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles('tiket-laporan'));
    }

    public function test_handled_tickets_are_read_only_including_pending_with_history(): void
    {
        $this->actingAs($this->owner);
        foreach (['proses', 'selesai', 'pending'] as $status) {
            $ticket = $this->ticket(['status' => $status]);
            if ($status === 'pending') {
                RiwayatPenanganan::create([
                    'tiket_laporan_id' => $ticket->id, 'admin_id' => $this->admin->id,
                    'status_update' => 'pending', 'catatan' => 'Menunggu suku cadang.',
                ]);
            }
            $this->get('/tickets')->assertOk()->assertDontSee(route('tickets.edit', $ticket));
            $this->get(route('tickets.edit', $ticket))->assertForbidden();
            $this->put(route('tickets.update', $ticket), $this->fields())->assertForbidden();
            $this->delete(route('tickets.destroy', $ticket))->assertForbidden();
        }
        $this->assertDatabaseCount('tiket_laporans', 3);
        $this->assertDatabaseCount('riwayat_penanganans', 1);
    }
}
