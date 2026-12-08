<?php

namespace App\Services;

use App\Models\Santri;
use Illuminate\Support\Facades\DB;

class SaldoService
{
    /**
     * Update saldo santri (tambah atau kurang)
     */
    public function updateSaldo(Santri $santri, float $amount, string $operation = 'add')
    {
        $saldoSebelum = $santri->saldo;

        if ($operation === 'add') {
            $santri->saldo += $amount;
        } else {
            $santri->saldo -= $amount;
        }

        $santri->save();

        return [
            'saldo_sebelum' => $saldoSebelum,
            'saldo_sesudah' => $santri->saldo,
        ];
    }

    /**
     * Cek apakah santri bisa melakukan pembelian dengan deposit
     */
    public function canPurchaseWithDeposit(Santri $santri, float $totalAmount): array
    {
        if ($santri->saldo >= $totalAmount) {
            return ['status' => true, 'message' => 'Saldo mencukupi'];
        }

        return [
            'status' => false,
            'message' => 'Saldo tidak mencukupi. Saldo: Rp ' . number_format($santri->saldo, 0, ',', '.') . ', Total Belanja: Rp ' . number_format($totalAmount, 0, ',', '.')
        ];
    }

    /**
     * Cek apakah santri bisa berhutang
     */
    public function canPurchaseWithDebt(Santri $santri, float $totalAmount): array
    {
        // Cek status hutang
        if ($santri->status_hutang !== 'diizinkan') {
            return [
                'status' => false,
                'message' => 'Santri belum diizinkan untuk berhutang. Status: ' . ucfirst($santri->status_hutang)
            ];
        }

        // Cek apakah santri aktif
        if (!$santri->is_active) {
            return [
                'status' => false,
                'message' => 'Santri tidak aktif'
            ];
        }

        // Hitung hutang sekarang (jika saldo negatif)
        $hutangSekarang = $santri->saldo < 0 ? abs($santri->saldo) : 0;
        $totalHutangSetelahBelanja = $hutangSekarang + $totalAmount;

        // Cek batas hutang
        if ($totalHutangSetelahBelanja > $santri->batas_hutang) {
            return [
                'status' => false,
                'message' => 'Melebihi batas hutang. Hutang sekarang: Rp ' . number_format($hutangSekarang, 0, ',', '.') .
                           ', Batas: Rp ' . number_format($santri->batas_hutang, 0, ',', '.') .
                           ', Total setelah belanja: Rp ' . number_format($totalHutangSetelahBelanja, 0, ',', '.')
            ];
        }

        return [
            'status' => true,
            'message' => 'Dapat berhutang',
            'hutang_sekarang' => $hutangSekarang,
            'sisa_limit' => $santri->batas_hutang - $totalHutangSetelahBelanja
        ];
    }

    /**
     * Cek apakah bisa menarik saldo
     */
    public function canWithdraw(Santri $santri, float $amount): array
    {
        if ($santri->saldo < $amount) {
            return [
                'status' => false,
                'message' => 'Saldo tidak mencukupi untuk penarikan. Saldo: Rp ' . number_format($santri->saldo, 0, ',', '.')
            ];
        }

        if ($amount <= 0) {
            return [
                'status' => false,
                'message' => 'Jumlah penarikan harus lebih dari 0'
            ];
        }

        return ['status' => true, 'message' => 'Dapat menarik saldo'];
    }

    /**
     * Get saldo info untuk display
     */
    public function getSaldoInfo(Santri $santri): array
    {
        $isDebt = $santri->saldo < 0;
        $amount = abs($santri->saldo);

        return [
            'type' => $isDebt ? 'hutang' : 'deposit',
            'amount' => $amount,
            'formatted' => 'Rp ' . number_format($amount, 0, ',', '.'),
            'color' => $isDebt ? 'danger' : 'success',
            'status' => $santri->status_hutang,
            'batas_hutang' => $santri->batas_hutang,
            'sisa_limit' => $santri->remainingDebtLimit(),
        ];
    }

    /**
     * Calculate percentage of debt limit used
     */
    public function getDebtPercentage(Santri $santri): float
    {
        if ($santri->batas_hutang <= 0) {
            return 0;
        }

        $hutang = $santri->saldo < 0 ? abs($santri->saldo) : 0;
        return ($hutang / $santri->batas_hutang) * 100;
    }

    /**
     * Check if santri is approaching debt limit (80% or more)
     */
    public function isApproachingLimit(Santri $santri): bool
    {
        return $this->getDebtPercentage($santri) >= 80;
    }
}
