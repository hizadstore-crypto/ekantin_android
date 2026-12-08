<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\TransactionService;
use App\Services\SaldoService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    protected $transactionService;
    protected $saldoService;

    public function __construct(TransactionService $transactionService, SaldoService $saldoService)
    {
        $this->transactionService = $transactionService;
        $this->saldoService = $saldoService;
    }

    /**
     * Show deposit form
     */
    public function depositForm()
    {
        return view('transactions.deposit');
    }

    /**
     * Process deposit
     */
    public function processDeposit(Request $request)
    {
        $validated = $request->validate([
            'santri_id' => 'required|exists:santri,id',
            'jumlah' => 'required|numeric|min:1',
            'keterangan' => 'nullable|string',
            'transaction_date' => 'nullable|date|before_or_equal:today',
        ]);

        try {
            $santri = Santri::findOrFail($validated['santri_id']);

            $transaction = $this->transactionService->processDeposit(
                $santri,
                $validated['jumlah'],
                auth()->id(),
                $validated['keterangan'] ?? null,
                $validated['transaction_date'] ?? null
            );

            return redirect()->route('transactions.receipt', $transaction->id)
                ->with('success', 'Deposit berhasil diproses');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show purchase form (POS)
     */
    public function purchaseForm()
    {
        return view('transactions.purchase');
    }

    /**
     * Process purchase
     */
    public function processPurchase(Request $request)
    {
        $validated = $request->validate([
            'santri_id' => 'required|exists:santri,id',
            'payment_method' => 'required|in:cash,deposit,hutang',
            'items' => 'sometimes|array',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'manual_items' => 'sometimes|array',
            'manual_items.*.nama' => 'required_with:manual_items|string',
            'manual_items.*.harga' => 'required_with:manual_items|numeric|min:1',
            'manual_items.*.quantity' => 'required_with:manual_items|integer|min:1',
            'keterangan' => 'nullable|string',
            'transaction_date' => 'nullable|date|before_or_equal:today',
        ]);

        // Validate at least one item type exists
        if (empty($validated['items']) && empty($validated['manual_items'])) {
            return back()->withErrors(['error' => 'Minimal harus ada 1 item dalam keranjang'])->withInput();
        }

        try {
            $santri = Santri::findOrFail($validated['santri_id']);

            $transaction = $this->transactionService->processPurchase(
                $santri,
                $validated['items'] ?? [],
                $validated['payment_method'],
                auth()->id(),
                $validated['keterangan'] ?? null,
                $validated['manual_items'] ?? [],
                $validated['transaction_date'] ?? null
            );

            return redirect()->route('transactions.receipt', $transaction->id)
                ->with('success', 'Pembelian berhasil diproses');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show debt payment form
     */
    public function paymentForm()
    {
        return view('transactions.payment');
    }

    /**
     * Process debt payment
     */
    public function processPayment(Request $request)
    {
        $validated = $request->validate([
            'santri_id' => 'required|exists:santri,id',
            'jumlah' => 'required|numeric|min:1',
            'keterangan' => 'nullable|string',
            'transaction_date' => 'nullable|date|before_or_equal:today',
        ]);

        try {
            $santri = Santri::findOrFail($validated['santri_id']);

            $transaction = $this->transactionService->processDebtPayment(
                $santri,
                $validated['jumlah'],
                auth()->id(),
                $validated['keterangan'] ?? null,
                $validated['transaction_date'] ?? null
            );

            return redirect()->route('transactions.receipt', $transaction->id)
                ->with('success', 'Pembayaran hutang berhasil diproses');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show withdrawal form
     */
    public function withdrawalForm()
    {
        return view('transactions.withdrawal');
    }

    /**
     * Process withdrawal
     */
    public function processWithdrawal(Request $request)
    {
        $validated = $request->validate([
            'santri_id' => 'required|exists:santri,id',
            'jumlah' => 'required|numeric|min:1',
            'keterangan' => 'nullable|string',
            'transaction_date' => 'nullable|date|before_or_equal:today',
        ]);

        try {
            $santri = Santri::findOrFail($validated['santri_id']);

            $transaction = $this->transactionService->processWithdrawal(
                $santri,
                $validated['jumlah'],
                auth()->id(),
                $validated['keterangan'] ?? null,
                $validated['transaction_date'] ?? null
            );

            return redirect()->route('transactions.receipt', $transaction->id)
                ->with('success', 'Penarikan saldo berhasil diproses');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show transaction receipt
     */
    public function receipt($id)
    {
        $transaction = Transaction::with(['santri', 'kasir', 'details.product'])->findOrFail($id);

        return view('transactions.receipt', compact('transaction'));
    }

    /**
     * Show transaction history
     */
    public function history(Request $request)
    {
        $query = Transaction::with(['santri', 'kasir', 'details'])
            ->latest();

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Filter by transaction type
        if ($request->filled('type')) {
            $query->where('transaction_type', $request->type);
        }

        // Search by code or santri name
        if ($request->filled('search') && trim($request->search) !== '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhereHas('santri', function ($q) use ($search) {
                        $q->where('nama', 'like', "%{$search}%");
                    });
            });
        }

        $transactions = $query->paginate(20)->withQueryString();

        return view('transactions.history', compact('transactions'));
    }

    /**
     * Delete transaction
     */
    public function destroy($id)
    {
        try {
            $transaction = Transaction::with(['santri', 'details'])->findOrFail($id);

            // Reverse saldo changes
            $santri = $transaction->santri;
            if ($santri) {
                // Reverse the transaction effect
                switch ($transaction->transaction_type) {
                    case 'deposit_masuk':
                    case 'pembayaran_hutang':
                        // Decrease saldo (reverse addition)
                        $santri->saldo -= $transaction->total_amount;
                        break;
                    case 'pembelian_cash':
                    case 'pembelian_deposit':
                    case 'pembelian_hutang':
                    case 'penarikan_saldo':
                        // Increase saldo (reverse deduction)
                        $santri->saldo += $transaction->total_amount;
                        break;
                }
                $santri->save();

                // Restore product stock if purchase transaction
                if (in_array($transaction->transaction_type, ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])) {
                    foreach ($transaction->details as $detail) {
                        if ($detail->product && $detail->jumlah > 0) {
                            $detail->product->stok += (int) $detail->jumlah;
                            $detail->product->save();
                        }
                    }
                }
            }

            // Delete transaction details first
            $transaction->details()->delete();

            // Delete transaction
            $transaction->delete();

            return redirect()->route('transactions.history')
                ->with('success', 'Transaksi berhasil dihapus dan saldo telah disesuaikan');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal menghapus transaksi: ' . $e->getMessage()]);
        }
    }

    /**
     * Get santri info for transaction (AJAX)
     */
    public function getSantriInfo($id)
    {
        $santri = Santri::findOrFail($id);
        $saldoInfo = $this->saldoService->getSaldoInfo($santri);

        return response()->json([
            'santri' => $santri,
            'saldo_info' => $saldoInfo,
        ]);
    }
}
