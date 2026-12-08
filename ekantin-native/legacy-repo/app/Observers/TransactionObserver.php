<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Services\SaldoRecalculateService;

class TransactionObserver
{
    protected $recalculateService;

    public function __construct(SaldoRecalculateService $recalculateService)
    {
        $this->recalculateService = $recalculateService;
    }

    /**
     * Handle the Transaction "created" event.
     */
    public function created(Transaction $transaction): void
    {
        // Recalculate saldo after new transaction is created
        if ($transaction->santri) {
            $this->recalculateService->recalculateSantriSaldo($transaction->santri);
        }
    }

    /**
     * Handle the Transaction "updated" event.
     */
    public function updated(Transaction $transaction): void
    {
        // Recalculate saldo if transaction date or amount changed
        if ($transaction->santri && $transaction->wasChanged(['transaction_date', 'total_amount', 'transaction_type'])) {
            $this->recalculateService->recalculateSantriSaldo($transaction->santri);
        }
    }

    /**
     * Handle the Transaction "deleted" event.
     */
    public function deleted(Transaction $transaction): void
    {
        // Recalculate saldo after transaction is deleted
        if ($transaction->santri) {
            $this->recalculateService->recalculateSantriSaldo($transaction->santri);
        }
    }
}
