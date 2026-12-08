<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Santri;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionService
{
    protected $saldoService;

    public function __construct(SaldoService $saldoService)
    {
        $this->saldoService = $saldoService;
    }

    /**
     * Generate unique transaction code
     */
    public function generateTransactionCode(?string $transactionDate = null): string
    {
        $date = $transactionDate ? \Carbon\Carbon::parse($transactionDate)->format('Ymd') : date('Ymd');
        $random = strtoupper(Str::random(6));
        return "TRX-{$date}-{$random}";
    }

    /**
     * Process deposit (top up saldo)
     */
    public function processDeposit(Santri $santri, float $amount, int $kasirId, ?string $keterangan = null, ?string $transactionDate = null): Transaction
    {
        DB::beginTransaction();

        try {
            // Validasi
            if ($amount <= 0) {
                throw new \Exception('Jumlah deposit harus lebih dari 0');
            }

            // Update saldo
            $saldoInfo = $this->saldoService->updateSaldo($santri, $amount, 'add');

            // Create transaction
            $finalTransactionDate = $transactionDate ? \Carbon\Carbon::parse($transactionDate) : now();
            $transaction = Transaction::create([
                'transaction_code' => $this->generateTransactionCode($finalTransactionDate),
                'santri_id' => $santri->id,
                'kasir_id' => $kasirId,
                'transaction_type' => 'deposit_masuk',
                'total_amount' => $amount,
                'payment_method' => 'cash',
                'saldo_sebelum' => $saldoInfo['saldo_sebelum'],
                'saldo_sesudah' => $saldoInfo['saldo_sesudah'],
                'keterangan' => $keterangan,
                'transaction_date' => $finalTransactionDate,
            ]);

            DB::commit();

            // Refresh transaction to get updated saldo after observer recalculation
            $transaction->refresh();

            return $transaction;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Process purchase transaction
     */
    public function processPurchase(
        Santri $santri,
        array $items, // [{product_id, quantity}, ...]
        string $paymentMethod,
        int $kasirId,
        ?string $keterangan = null,
        array $manualItems = [], // [{nama, harga, quantity}, ...]
        ?string $transactionDate = null
    ): Transaction {
        DB::beginTransaction();

        try {
            // Calculate total
            $totalAmount = 0;
            $purchaseItems = [];

            // Process regular items (from database)
            foreach ($items as $item) {
                $product = Product::findOrFail($item['product_id']);

                if (!$product->is_active) {
                    throw new \Exception("Produk {$product->nama_produk} tidak aktif");
                }

                $quantity = $item['quantity'];
                $subtotal = $product->harga * $quantity;
                $totalAmount += $subtotal;

                $purchaseItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'is_manual' => false,
                ];
            }

            // Process manual items
            foreach ($manualItems as $item) {
                $quantity = $item['quantity'];
                $harga = $item['harga'];
                $subtotal = $harga * $quantity;
                $totalAmount += $subtotal;

                $purchaseItems[] = [
                    'product' => null, // No product object for manual items
                    'nama' => $item['nama'],
                    'harga' => $harga,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'is_manual' => true,
                ];
            }

            // Validate payment method
            if ($paymentMethod === 'deposit') {
                $validation = $this->saldoService->canPurchaseWithDeposit($santri, $totalAmount);
                if (!$validation['status']) {
                    throw new \Exception($validation['message']);
                }
            } elseif ($paymentMethod === 'hutang') {
                $validation = $this->saldoService->canPurchaseWithDebt($santri, $totalAmount);
                if (!$validation['status']) {
                    throw new \Exception($validation['message']);
                }
            }

            // Determine transaction type
            $transactionType = match ($paymentMethod) {
                'cash' => 'pembelian_cash',
                'deposit' => 'pembelian_deposit',
                'hutang' => 'pembelian_hutang',
                default => throw new \Exception('Invalid payment method')
            };

            // Update saldo if not cash
            $saldoSebelum = $santri->saldo;
            $saldoSesudah = $saldoSebelum;

            if ($paymentMethod !== 'cash') {
                $saldoInfo = $this->saldoService->updateSaldo($santri, $totalAmount, 'subtract');
                $saldoSesudah = $saldoInfo['saldo_sesudah'];
            }

            // Create transaction
            $finalTransactionDate = $transactionDate ? \Carbon\Carbon::parse($transactionDate) : now();
            $transaction = Transaction::create([
                'transaction_code' => $this->generateTransactionCode($finalTransactionDate),
                'santri_id' => $santri->id,
                'kasir_id' => $kasirId,
                'transaction_type' => $transactionType,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'saldo_sebelum' => $saldoSebelum,
                'saldo_sesudah' => $saldoSesudah,
                'keterangan' => $keterangan,
                'transaction_date' => $finalTransactionDate,
            ]);

            // Create transaction details
            foreach ($purchaseItems as $item) {
                if ($item['is_manual']) {
                    // Manual item - no product reference
                    TransactionDetail::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => null,
                        'nama_produk' => $item['nama'],
                        'harga' => $item['harga'],
                        'quantity' => $item['quantity'],
                        'subtotal' => $item['subtotal'],
                    ]);
                } else {
                    // Regular item from database
                    TransactionDetail::create([
                        'transaction_id' => $transaction->id,
                        'product_id' => $item['product']->id,
                        'nama_produk' => $item['product']->nama_produk,
                        'harga' => $item['product']->harga,
                        'quantity' => $item['quantity'],
                        'subtotal' => $item['subtotal'],
                    ]);

                    // Update stock if tracked
                    if ($item['product']->stok > 0) {
                        $item['product']->reduceStock($item['quantity']);
                    }
                }
            }

            DB::commit();

            // Refresh transaction to get updated saldo after observer recalculation
            $transaction->refresh();

            return $transaction;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Process debt payment
     */
    public function processDebtPayment(Santri $santri, float $amount, int $kasirId, ?string $keterangan = null, ?string $transactionDate = null): Transaction
    {
        DB::beginTransaction();

        try {
            // Validasi
            if ($amount <= 0) {
                throw new \Exception('Jumlah pembayaran harus lebih dari 0');
            }

            if ($santri->saldo >= 0) {
                throw new \Exception('Santri tidak memiliki hutang');
            }

            // Update saldo (mengurangi hutang = menambah saldo)
            $saldoInfo = $this->saldoService->updateSaldo($santri, $amount, 'add');

            // Create transaction
            $finalTransactionDate = $transactionDate ? \Carbon\Carbon::parse($transactionDate) : now();
            $transaction = Transaction::create([
                'transaction_code' => $this->generateTransactionCode($finalTransactionDate),
                'santri_id' => $santri->id,
                'kasir_id' => $kasirId,
                'transaction_type' => 'pembayaran_hutang',
                'total_amount' => $amount,
                'payment_method' => 'cash',
                'saldo_sebelum' => $saldoInfo['saldo_sebelum'],
                'saldo_sesudah' => $saldoInfo['saldo_sesudah'],
                'keterangan' => $keterangan,
                'transaction_date' => $finalTransactionDate,
            ]);

            DB::commit();

            // Refresh transaction to get updated saldo after observer recalculation
            $transaction->refresh();

            return $transaction;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Process balance withdrawal
     */
    public function processWithdrawal(Santri $santri, float $amount, int $kasirId, ?string $keterangan = null, ?string $transactionDate = null): Transaction
    {
        DB::beginTransaction();

        try {
            // Validasi
            $validation = $this->saldoService->canWithdraw($santri, $amount);
            if (!$validation['status']) {
                throw new \Exception($validation['message']);
            }

            // Update saldo
            $saldoInfo = $this->saldoService->updateSaldo($santri, $amount, 'subtract');

            // Create transaction
            $finalTransactionDate = $transactionDate ? \Carbon\Carbon::parse($transactionDate) : now();
            $transaction = Transaction::create([
                'transaction_code' => $this->generateTransactionCode($finalTransactionDate),
                'santri_id' => $santri->id,
                'kasir_id' => $kasirId,
                'transaction_type' => 'penarikan_saldo',
                'total_amount' => $amount,
                'payment_method' => 'cash',
                'saldo_sebelum' => $saldoInfo['saldo_sebelum'],
                'saldo_sesudah' => $saldoInfo['saldo_sesudah'],
                'keterangan' => $keterangan,
                'transaction_date' => $finalTransactionDate,
            ]);

            DB::commit();

            DB::commit();

            // Refresh transaction to get updated saldo after observer recalculation
            $transaction->refresh();

            return $transaction;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
