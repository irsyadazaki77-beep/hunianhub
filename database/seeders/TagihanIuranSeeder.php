<?php

namespace Database\Seeders;

use App\Models\TagihanIuran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class TagihanIuranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tambah 5 unit terisi + penghuni dummy jika total unit terisi masih kurang dari 7
        $kekuranganUnit = max(0, 7 - Unit::where('status', 'terisi')->count());

        for ($i = 0; $i < $kekuranganUnit; $i++) {
            $unit = Unit::factory()->terisi()->create();

            User::factory()->create([
                'unit_id' => $unit->id,
                'no_hp' => '08'.fake()->numerify('##########'),
                'role' => 'penghuni',
            ]);
        }

        // Ambil semua penghuni yang sudah menempati unit
        $penghunis = User::where('role', 'penghuni')
            ->whereNotNull('unit_id')
            ->with('unit')
            ->get();

        $periodes = ['Oktober 2026', 'November 2026', 'Desember 2026'];

        foreach ($penghunis as $penghuni) {
            if (! $penghuni->unit) {
                continue;
            }

            foreach ($periodes as $periode) {
                // Lewati jika tagihan unit & periode ini sudah ada
                $sudahAda = TagihanIuran::where('unit_id', $penghuni->unit_id)
                    ->where('periode', $periode)
                    ->exists();

                if ($sudahAda) {
                    continue;
                }

                // Tentukan status dummy yang realistis per bulan
                $factory = match ($periode) {
                    'Oktober 2026' => TagihanIuran::factory()->lunas(),
                    'November 2026' => fake()->boolean(70)
                        ? TagihanIuran::factory()->lunas()
                        : TagihanIuran::factory()->menungguVerifikasi(),
                    default => fake()->randomElement([
                        TagihanIuran::factory()->belumBayar(),
                        TagihanIuran::factory()->menungguVerifikasi(),
                        TagihanIuran::factory()->lunas(),
                    ]),
                };

                $factory->create([
                    'unit_id' => $penghuni->unit_id,
                    'user_id' => $penghuni->id,
                    'periode' => $periode,
                    'nominal' => $penghuni->unit->nominal_iuran,
                ]);
            }
        }
    }
}
