<?php

namespace Tests\Feature;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TerasAssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_teras_endpoints(): void
    {
        $this->postJson(route('teras.chat'), ['message' => 'Halo'])->assertUnauthorized();
        $this->postJson(route('teras.reset'))->assertUnauthorized();
    }

    public function test_fast_path_answers_status_without_calling_llm(): void
    {
        Http::fake();

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penghuni',
            'status_lapor_rt' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($user)
            ->postJson(route('teras.chat'), ['message' => 'Cek status lapor RT saya'])
            ->assertOk()
            ->assertJson(['mode' => 'local'])
            ->assertJsonFragment(['mode' => 'local']);

        Http::assertNothingSent();
    }

    public function test_damage_report_calls_class_ai_with_auto_fill_draft_and_no_nik(): void
    {
        config()->set('services.class_ai.base_url', 'https://router.classai.id/v1');
        config()->set('services.class_ai.api_key', 'test-key');
        config()->set('services.class_ai.model', 'deepseek-v4.1-flash');

        Http::fake([
            'https://router.classai.id/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => "Judul: Keran kamar mandi bocor\nKategori: air\nDeskripsi: Keran menetes terus sejak pagi di kamar mandi."]],
                ],
                'usage' => ['prompt_tokens' => 95, 'completion_tokens' => 30, 'total_tokens' => 125],
            ], 200),
        ]);

        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar A-01']);
        $user = User::factory()->create([
            'role' => 'penghuni',
            'unit_id' => $unit->id,
            'nik' => '3578010101019999',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('teras.chat'), ['message' => 'Keran kamar mandi bocor dari tadi pagi']);

        $response->assertOk()
            ->assertJson(['mode' => 'ai']);

        $this->assertNotEmpty($response->json('draft'));
        $this->assertSame('air', $response->json('draft.kategori'));

        Http::assertSent(function ($request) {
            $body = json_encode($request->data());

            return str_contains($body, 'Kamar A-01')
                && ! str_contains($body, '3578010101019999');
        });
    }

    public function test_penghuni_can_create_ticket_from_teras_draft_and_prevent_duplicate(): void
    {
        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar B-02']);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);
        $admin = User::factory()->create(['role' => 'admin']);

        // Admin cannot create ticket via Teras penghuni endpoint
        $this->actingAs($admin)
            ->postJson(route('teras.tickets.store'), [
                'judul' => 'Air mati',
                'kategori' => 'air',
                'deskripsi' => 'Air tidak keluar sama sekali.',
            ])
            ->assertForbidden();

        // Penghuni creates ticket successfully
        $this->actingAs($penghuni)
            ->postJson(route('teras.tickets.store'), [
                'judul' => 'Air mati total',
                'kategori' => 'air',
                'deskripsi' => 'Air tidak keluar sejak pagi.',
            ])
            ->assertCreated()
            ->assertJson(['status' => 'created']);

        $this->assertDatabaseHas('tiket_laporans', [
            'user_id' => $penghuni->id,
            'unit_id' => $unit->id,
            'judul' => 'Air mati total',
            'kategori' => 'air',
            'status' => 'pending',
        ]);

        // Duplicate within 10 minutes returns 409
        $this->actingAs($penghuni)
            ->postJson(route('teras.tickets.store'), [
                'judul' => 'Air mati total',
                'kategori' => 'air',
                'deskripsi' => 'Air tidak keluar sejak pagi.',
            ])
            ->assertStatus(409);
    }

    public function test_daily_quota_prevents_extra_llm_calls(): void
    {
        config()->set('services.class_ai.api_key', 'test-key');
        config()->set('services.class_ai.daily_quota', 2);

        Http::fake();

        $user = User::factory()->create(['role' => 'penghuni']);
        Cache::put("teras_quota:{$user->id}:".now()->toDateString(), 2, now()->endOfDay());

        $this->actingAs($user)
            ->postJson(route('teras.chat'), ['message' => 'Ceritakan tips hemat listrik dong'])
            ->assertOk()
            ->assertJson(['mode' => 'quota']);

        Http::assertNothingSent();
    }

    public function test_reset_clears_chat_history(): void
    {
        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->withSession(['teras_chat_history' => [['role' => 'user', 'content' => 'Halo']]])
            ->postJson(route('teras.reset'))
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertFalse(session()->has('teras_chat_history'));
    }
}
