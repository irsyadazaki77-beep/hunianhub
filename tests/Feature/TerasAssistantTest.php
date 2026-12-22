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

    public function test_admin_fast_path_answers_finance_empty_units_and_tokens_without_llm(): void
    {
        Http::fake();

        Unit::factory()->kosong()->create(['nama_unit' => 'Kamar C-03']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->postJson(route('teras.chat'), ['message' => 'Rekap keuangan iuran'])
            ->assertOk()
            ->assertJson(['mode' => 'local'])
            ->assertSee('Sudah masuk (lunas)')
            ->assertJsonFragment(['label' => 'Kelola Tagihan', 'url' => route('tagihan.index')]);

        $this->actingAs($admin)
            ->postJson(route('teras.chat'), ['message' => 'Ada unit kosong?'])
            ->assertOk()
            ->assertJson(['mode' => 'local'])
            ->assertSee('Kamar C-03');

        $this->actingAs($admin)
            ->postJson(route('teras.chat'), ['message' => 'Cek pemakaian token AI'])
            ->assertOk()
            ->assertJson(['mode' => 'local'])
            ->assertSee('Total token terpakai');

        Http::assertNothingSent();
    }

    public function test_api_error_falls_back_to_offline_and_refunds_quota(): void
    {
        config()->set('services.class_ai.base_url', 'https://router.classai.id/v1');
        config()->set('services.class_ai.api_key', 'test-key');
        config()->set('services.class_ai.daily_quota', 5);

        Http::fake([
            'https://router.classai.id/v1/chat/completions' => Http::response(['error' => 'server error'], 500),
        ]);

        $user = User::factory()->create(['role' => 'penghuni']);
        $quotaKey = "teras_quota:{$user->id}:".now()->toDateString();

        $this->actingAs($user)
            ->postJson(route('teras.chat'), ['message' => 'Ceritakan tips hemat listrik dong'])
            ->assertOk()
            ->assertJson([
                'mode' => 'offline',
                'quota_remaining' => 5,
            ]);

        $this->assertSame(0, (int) Cache::get($quotaKey, 0));
    }

    public function test_draft_id_is_returned_and_marks_draft_sent(): void
    {
        config()->set('services.class_ai.base_url', 'https://router.classai.id/v1');
        config()->set('services.class_ai.api_key', 'test-key');

        Http::fake([
            'https://router.classai.id/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => "Judul: Lampu lorong mati\nKategori: listrik\nDeskripsi: Lampu di depan kamar mati total sejak semalam."]],
                ],
            ], 200),
        ]);

        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar D-04']);
        $user = User::factory()->create(['role' => 'penghuni', 'unit_id' => $unit->id]);

        $chatRes = $this->actingAs($user)
            ->postJson(route('teras.chat'), ['message' => 'Lampu lorong depan kamar mati']);

        $chatRes->assertOk();
        $draftId = $chatRes->json('draft.draft_id');
        $this->assertNotEmpty($draftId);

        // Pass a wrong message_index to verify matching falls back to draft_id
        $this->actingAs($user)
            ->postJson(route('teras.tickets.store'), [
                'judul' => 'Lampu lorong mati',
                'kategori' => 'listrik',
                'deskripsi' => 'Lampu di depan kamar mati total sejak semalam.',
                'draft_id' => $draftId,
                'message_index' => 999,
            ])
            ->assertCreated();

        $history = session('teras_chat_history', []);
        $matched = collect($history)->first(fn ($item) => ($item['draft']['draft_id'] ?? null) === $draftId);
        $this->assertNotNull($matched);
        $this->assertNotEmpty($matched['draft']['sent_ticket_code'] ?? null);
    }

    public function test_penghuni_can_cancel_draft_and_persist_in_session(): void
    {
        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->withSession([
                'teras_chat_history' => [[
                    'role' => 'assistant',
                    'content' => 'Draft siap.',
                    'draft' => [
                        'draft_id' => 'draft-abc-123',
                        'judul' => 'AC kurang dingin',
                        'kategori' => 'listrik',
                        'deskripsi' => 'AC tidak dingin sejak siang.',
                    ],
                ]],
            ])
            ->postJson(route('teras.drafts.cancel'), ['draft_id' => 'draft-abc-123'])
            ->assertOk()
            ->assertJson(['status' => 'canceled']);

        $this->assertTrue(session('teras_chat_history.0.draft.canceled', false));
    }
}
