<?php

namespace Database\Factories;

use App\Models\TiketLaporan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TiketLaporan>
 */
class TiketLaporanFactory extends Factory
{
    protected $model = TiketLaporan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'unit_id' => Unit::query()->inRandomOrder()->value('id') ?? Unit::factory(),
            'judul' => fake()->randomElement([
                'Lampu lorong mati',
                'Saluran air kamar mandi mampet',
                'Pintu gerbang susah dikunci',
                'Wi-Fi lambat di lantai 1',
                'Tempat sampah penuh',
                'Stop kontak kamar longgar',
            ]),
            'kategori' => fake()->randomElement(['air', 'listrik', 'wifi', 'kebersihan', 'lainnya']),
            'deskripsi' => fake()->sentence(12),
            'foto_bukti' => null,
            'status' => fake()->randomElement(['pending', 'proses', 'selesai']),
        ];
    }
}
