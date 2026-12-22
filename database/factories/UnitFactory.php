<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tipe = fake()->randomElement(['kamar', 'rumah']);
        $namaUnit = $tipe === 'kamar'
            ? 'Kamar '.fake()->randomElement(['A', 'B', 'C']).'-'.fake()->unique()->numberBetween(10, 99)
            : 'Blok '.fake()->randomElement(['D', 'E', 'F']).'-'.fake()->unique()->numberBetween(10, 99);

        return [
            'nama_unit' => $namaUnit,
            'tipe' => $tipe,
            'nominal_iuran' => $tipe === 'kamar'
                ? fake()->randomElement([750000, 850000, 950000, 1000000])
                : fake()->randomElement([100000, 150000, 200000]),
            'status' => fake()->randomElement(['terisi', 'kosong']),
        ];
    }

    public function terisi(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'terisi',
        ]);
    }

    public function kosong(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'kosong',
        ]);
    }
}
