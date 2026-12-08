<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Santri;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class CreateInitialBalanceTransactions extends Seeder
{
    public function run(): void
    {
        DB::beginTransaction();
        try {
            $santriList = Santri::where('saldo', '!=', 0)->get();

            $created = 0;
            $skipped = 0;

            foreach ($santriList as $santri) {
                $hasInitialTransaction = Transaction::where('santri_id', $santri->id)
                    ->where('keterangan', 'Saldo Awal Santri')
                    ->exists();

                if ($hasInitialTransaction) {
                    $skipped++;
                    continue;
                }

                $earliestTransaction = Transaction::where('santri_id', $santri->id)
                    ->orderBy('transaction_date')
                    ->orderBy('id')
                    ->first();

                $initialSaldo = $earliestTransaction ? $earliestTransaction->saldo_sebelum : $santri->saldo;

                if ($initialSaldo == 0) {
                    $skipped++;
                    continue;
                }

                $transactionType = $initialSaldo >= 0 ? 'deposit_masuk' : 'pembelian_hutang';

                Transaction::create([
                    'transaction_code' => 'SALDO-AWAL-' . $santri->nomor_induk,
                    'santri_id' => $santri->id,
                    'kasir_id' => 1,
                    'transaction_type' => $transactionType,
                    'payment_method' => 'cash',
                    'total_amount' => $initialSaldo,
                    'saldo_sebelum' => 0,
                    'saldo_sesudah' => $initialSaldo,
                    'keterangan' => 'Saldo Awal Santri',
                    'transaction_date' => '1900-01-01 00:00:00',
                ]);

                $created++;
            }

            DB::commit();

            $this->command->info("✅ Berhasil membuat {$created} transaksi saldo awal");
            $this->command->info("⏭️  Dilewati {$skipped} santri (sudah ada transaksi saldo awal)");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error("❌ Error: " . $e->getMessage());
        }
    }
}
