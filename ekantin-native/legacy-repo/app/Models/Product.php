<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_produk',
        'nama_produk',
        'harga',
        'stok',
        'kategori',
        'is_active',
    ];

    protected $casts = [
        'harga' => 'decimal:2',
        'stok' => 'integer',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    // Helper methods
    public function isAvailable()
    {
        return $this->is_active && $this->stok > 0;
    }

    public function reduceStock($quantity)
    {
        $this->stok -= $quantity;
        $this->save();
    }

    public function addStock($quantity)
    {
        $this->stok += $quantity;
        $this->save();
    }
}
