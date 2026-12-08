<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Santri>
 */
class SantriFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statusHutang = fake()->randomElement(['belum_diizinkan', 'diizinkan', 'diblokir']);
        $saldo = fake()->randomElement([
            fake()->numberBetween(0, 500000), // deposit positif
            -1 * fake()->numberBetween(0, 100000), // hutang negatif
            0
        ]);

        return [
            'nomor_induk' => fake()->unique()->numerify('SNT-####'),
            'nama' => fake()->name(),
            'kelas_kamar' => fake()->randomElement(['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B', '5A', '5B', '6A', '6B']),
            'nama_orang_tua' => fake()->name(),
            'no_hp_orang_tua' => fake()->numerify('08##########'),
            'saldo' => $saldo,
            'status_hutang' => $statusHutang,
            'batas_hutang' => $statusHutang === 'diizinkan' ? fake()->numberBetween(50000, 300000) : 0,
            'is_active' => fake()->boolean(90), // 90% aktif
            'approved_by' => $statusHutang !== 'belum_diizinkan' ? fake()->numberBetween(1, 2) : null,
            'approved_at' => $statusHutang !== 'belum_diizinkan' ? fake()->dateTimeBetween('-3 months', 'now') : null,
        ];
    }
}
