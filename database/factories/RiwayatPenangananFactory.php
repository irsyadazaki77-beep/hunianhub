<?php

namespace Database\Factories;

use App\Models\RiwayatPenanganan;
use App\Models\TiketLaporan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiwayatPenanganan>
 */
class RiwayatPenangananFactory extends Factory
{
    protected $model = RiwayatPenanganan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tiket_laporan_id' => TiketLaporan::factory(),
            'admin_id' => User::query()->where('role', 'admin')->value('id') ?? User::factory()->create(['role' => 'admin'])->id,
            'status_update' => fake()->randomElement(['pending', 'proses', 'selesai']),
            'catatan' => fake()->sentence(10),
            'foto_hasil' => null,
        ];
    }
}
