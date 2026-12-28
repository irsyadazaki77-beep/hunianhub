<?php

namespace Database\Factories;

use App\Models\TagihanIuran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TagihanIuran>
 */
class TagihanIuranFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $bulan = fake()->randomElement([
            'September', 'Oktober', 'November', 'Desember',
        ]);
        $status = fake()->randomElement([
            'belum_bayar',
            'menunggu_verifikasi',
            'lunas',
        ]);

        return [
            'unit_id' => Unit::factory(),
            'user_id' => User::factory(),
            'periode' => "{$bulan} 2026",
            'nominal' => fake()->randomElement([150000, 200000, 750000, 850000, 1000000]),
            'status' => $status,
            'bukti_bayar' => null,
            'tanggal_bayar' => $status === 'lunas' ? fake()->dateTimeBetween('-2 months', 'now') : null,
        ];
    }

    public function belumBayar(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'belum_bayar',
            'bukti_bayar' => null,
            'tanggal_bayar' => null,
        ]);
    }

    public function menungguVerifikasi(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'menunggu_verifikasi',
            'tanggal_bayar' => null,
        ]);
    }

    public function lunas(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'lunas',
            'tanggal_bayar' => fake()->dateTimeBetween('-2 months', 'now'),
        ]);
    }
}
