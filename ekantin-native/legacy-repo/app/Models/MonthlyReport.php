<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'santri_id',
        'bulan',
        'tahun',
        'total_pembelian',
        'total_deposit',
        'total_pembayaran_hutang',
        'saldo_akhir',
        'sent_to_parent',
        'sent_at',
    ];

    protected $casts = [
        'bulan' => 'integer',
        'tahun' => 'integer',
        'total_pembelian' => 'decimal:2',
        'total_deposit' => 'decimal:2',
        'total_pembayaran_hutang' => 'decimal:2',
        'saldo_akhir' => 'decimal:2',
        'sent_to_parent' => 'boolean',
        'sent_at' => 'datetime',
    ];

    // Relationships
    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }

    // Helper methods
    public function getBulanName()
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $months[$this->bulan] ?? '';
    }

    public function getPeriod()
    {
        return $this->getBulanName() . ' ' . $this->tahun;
    }
}
