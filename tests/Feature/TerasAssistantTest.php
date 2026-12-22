<?php

namespace Tests\Feature;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_penghuni_chat_uses_class_ai_and_never_sends_sensitive_nik_or_password(): void
    {
        config()->set('services.class_ai.base_url', 'https://router.classai.id/v1');
        config()->set('services.class_ai.api_key', 'test-key');
        config()->set('services.class_ai.model', 'deepseek-v4.1-flash');

        Http::fake([
            'https://router.classai.id/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Halo Budi! Status lapor RT kamu masih menunggu verifikasi ya.']],
                ],
            ], 200),
        ]);

        $unit = Unit::factory()->terisi()->create(['nama_unit' => 'Kamar A-01']);
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penghuni',
            'unit_id' => $unit->id,
            'nik' => '3578010101019999',
            'status_lapor_rt' => 'menunggu_verifikasi',
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('teras.chat'), ['message' => 'Cek status lapor RT saya']);

        $response->assertOk()
            ->assertJson([
                'mode' => 'online',
                'reply' => 'Halo Budi! Status lapor RT kamu masih menunggu verifikasi ya.',
            ]);

        Http::assertSent(function ($request) {
            $body = json_encode($request->data());

            return str_contains($body, 'Kamar A-01')
                && ! str_contains($body, '3578010101019999');
        });
    }

    public function test_offline_fallback_works_when_api_fails(): void
    {
        config()->set('services.class_ai.api_key', 'test-key');

        Http::fake([
            'https://router.classai.id/v1/chat/completions' => Http::response([], 500),
        ]);

        $user = User::factory()->create([
            'role' => 'penghuni',
            'status_lapor_rt' => 'belum_lapor',
        ]);

        $this->actingAs($user)
            ->postJson(route('teras.chat'), ['message' => 'status lapor rt'])
            ->assertOk()
            ->assertJson(['mode' => 'offline']);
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
