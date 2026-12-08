<?php

namespace App\Imports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;

class ProductImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnError, SkipsOnFailure
{
    use SkipsErrors, SkipsFailures;

    public $imported = 0;
    public $skipped = 0;

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // Skip jika kode produk kosong
        if (empty($row['kode_produk'])) {
            $this->skipped++;
            return null;
        }

        // Cek apakah kode produk sudah ada
        $exists = Product::where('kode_produk', $row['kode_produk'])->exists();
        if ($exists) {
            $this->skipped++;
            return null;
        }

        $this->imported++;

        return new Product([
            'kode_produk' => $row['kode_produk'],
            'nama_produk' => $row['nama_produk'],
            'harga' => $row['harga'] ?? 0,
            'stok' => $row['stok'] ?? 0,
            'kategori' => $row['kategori'] ?? null,
            'is_active' => !isset($row['status']) || strtolower($row['status']) != 'nonaktif',
        ]);
    }

    public function rules(): array
    {
        return [
            'kode_produk' => 'required|unique:products,kode_produk',
            'nama_produk' => 'required|string|max:255',
            'harga' => 'nullable|numeric|min:0',
            'stok' => 'nullable|integer|min:0',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'kode_produk.required' => 'Kode produk wajib diisi',
            'kode_produk.unique' => 'Kode produk sudah terdaftar',
            'nama_produk.required' => 'Nama produk wajib diisi',
        ];
    }
}
