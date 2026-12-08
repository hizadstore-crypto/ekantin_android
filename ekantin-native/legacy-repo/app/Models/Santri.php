<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Santri extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'santri';

    protected $fillable = [
        'nomor_induk',
        'nama',
        'kelas_kamar',
        'nama_orang_tua',
        'no_hp_orang_tua',
        'saldo',
        'status_hutang',
        'batas_hutang',
        'is_active',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'saldo' => 'decimal:2',
        'batas_hutang' => 'decimal:2',
        'is_active' => 'boolean',
        'approved_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($santri) {
            // Restore product stock before deleting transactions
            foreach ($santri->transactions as $transaction) {
                if (in_array($transaction->transaction_type, ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])) {
                    foreach ($transaction->details as $detail) {
                        if ($detail->product && $detail->jumlah > 0) {
                            $detail->product->stok += (int) $detail->jumlah;
                            $detail->product->save();
                        }
                    }
                }
            }
        });
    }

    // Relationships
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function approvalHistories()
    {
        return $this->hasMany(SantriApprovalHistory::class);
    }

    public function monthlyReports()
    {
        return $this->hasMany(MonthlyReport::class);
    }

    // Helper methods
    public function hasPositiveBalance()
    {
        return $this->saldo > 0;
    }

    public function hasDebt()
    {
        return $this->saldo < 0;
    }

    public function canBorrow()
    {
        return $this->status_hutang === 'diizinkan' && $this->is_active;
    }

    public function remainingDebtLimit()
    {
        if ($this->saldo >= 0) {
            return $this->batas_hutang;
        }
        return $this->batas_hutang - abs($this->saldo);
    }
}
