<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kategoriList = ['Makanan', 'Minuman', 'Snack', 'Alat Tulis', 'Perlengkapan'];

        return [
            'kode_produk' => fake()->unique()->bothify('PRD-###??'),
            'nama_produk' => fake()->words(3, true),
            'harga' => fake()->numberBetween(1000, 50000),
            'stok' => fake()->numberBetween(0, 100),
            'kategori' => fake()->randomElement($kategoriList),
            'is_active' => fake()->boolean(95), // 95% aktif
        ];
    }
}
