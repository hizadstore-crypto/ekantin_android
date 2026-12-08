<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create some specific products
        $specificProducts = [
            ['kode_produk' => 'MKN-001', 'nama_produk' => 'Nasi Goreng', 'harga' => 15000, 'kategori' => 'Makanan', 'stok' => 50],
            ['kode_produk' => 'MKN-002', 'nama_produk' => 'Mie Ayam', 'harga' => 12000, 'kategori' => 'Makanan', 'stok' => 50],
            ['kode_produk' => 'MKN-003', 'nama_produk' => 'Soto Ayam', 'harga' => 13000, 'kategori' => 'Makanan', 'stok' => 30],
            ['kode_produk' => 'MIN-001', 'nama_produk' => 'Es Teh Manis', 'harga' => 3000, 'kategori' => 'Minuman', 'stok' => 100],
            ['kode_produk' => 'MIN-002', 'nama_produk' => 'Air Mineral', 'harga' => 2000, 'kategori' => 'Minuman', 'stok' => 200],
            ['kode_produk' => 'MIN-003', 'nama_produk' => 'Jus Jeruk', 'harga' => 5000, 'kategori' => 'Minuman', 'stok' => 50],
            ['kode_produk' => 'SNK-001', 'nama_produk' => 'Keripik Singkong', 'harga' => 8000, 'kategori' => 'Snack', 'stok' => 80],
            ['kode_produk' => 'SNK-002', 'nama_produk' => 'Roti Bakar', 'harga' => 10000, 'kategori' => 'Snack', 'stok' => 40],
            ['kode_produk' => 'ATK-001', 'nama_produk' => 'Pulpen Biru', 'harga' => 3000, 'kategori' => 'Alat Tulis', 'stok' => 100],
            ['kode_produk' => 'ATK-002', 'nama_produk' => 'Buku Tulis', 'harga' => 5000, 'kategori' => 'Alat Tulis', 'stok' => 60],
        ];

        foreach ($specificProducts as $product) {
            Product::create($product);
        }

        // Create random products
        Product::factory()->count(20)->create();

        $this->command->info('30 products created (10 specific + 20 random)');
    }
}
