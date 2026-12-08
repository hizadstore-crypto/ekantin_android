<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_code',
        'santri_id',
        'kasir_id',
        'transaction_type',
        'total_amount',
        'payment_method',
        'saldo_sebelum',
        'saldo_sesudah',
        'keterangan',
        'transaction_date',
        'wa_sent_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'saldo_sebelum' => 'decimal:2',
        'saldo_sesudah' => 'decimal:2',
        'transaction_date' => 'datetime',
        'wa_sent_at' => 'datetime',
    ];

    // Relationships
    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    // Helper methods
    public function isPurchase()
    {
        return in_array($this->transaction_type, ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang']);
    }

    public function isDeposit()
    {
        return $this->transaction_type === 'deposit_masuk';
    }

    public function isPayment()
    {
        return $this->transaction_type === 'pembayaran_hutang';
    }

    public function isWithdrawal()
    {
        return $this->transaction_type === 'penarikan_saldo';
    }
}
