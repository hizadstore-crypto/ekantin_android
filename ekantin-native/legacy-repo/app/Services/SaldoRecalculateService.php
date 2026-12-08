<?php

namespace App\Services;

use App\Models\Santri;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SaldoRecalculateService
{
    /**
     * Recalculate all transaction saldo for a specific santri
     * This ensures saldo_sebelum and saldo_sesudah are always accurate
     * even when transactions are added out of order
     */
    public function recalculateSantriSaldo(Santri $santri): void
    {
        DB::beginTransaction();
        try {
            // Get all transactions in correct chronological order
            $transactions = Transaction::where('santri_id', $santri->id)
                ->orderBy('transaction_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $currentSaldo = 0;

            foreach ($transactions as $transaction) {
                $saldoSebelum = $currentSaldo;

                // Calculate saldo change based on transaction type
                if ($transaction->keterangan === 'Saldo Awal Santri') {
                    // Saldo awal: from 0 to initial saldo
                    $currentSaldo = $transaction->total_amount;
                } elseif (in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang'])) {
                    // Add to saldo (debit)
                    $currentSaldo += abs($transaction->total_amount);
                } else {
                    // Subtract from saldo (kredit) - pembelian or penarikan
                    $currentSaldo -= abs($transaction->total_amount);
                }

                // Update transaction saldo fields
                $transaction->saldo_sebelum = $saldoSebelum;
                $transaction->saldo_sesudah = $currentSaldo;
                $transaction->saveQuietly(); // Save without triggering events
            }

            // Update santri final saldo
            $santri->saldo = $currentSaldo;
            $santri->saveQuietly();

            DB::commit();

            Log::info("Recalculated saldo for santri {$santri->id} ({$santri->nama}). Final saldo: {$currentSaldo}");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to recalculate saldo for santri {$santri->id}: " . $e->getMessage());
            throw $e;
        }
    }
}
