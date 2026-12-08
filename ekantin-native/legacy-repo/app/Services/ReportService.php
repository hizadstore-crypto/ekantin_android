<?php

namespace App\Services;

use App\Models\MonthlyReport;
use App\Models\Santri;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Generate monthly report for a santri
     */
    public function generateMonthlyReport(Santri $santri, int $bulan, int $tahun): MonthlyReport
    {
        // Get transactions for the month
        $transactions = Transaction::where('santri_id', $santri->id)
            ->whereYear('transaction_date', $tahun)
            ->whereMonth('transaction_date', $bulan)
            ->get();

        // Calculate totals
        $totalPembelian = $transactions
            ->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
            ->sum('total_amount');

        $totalDeposit = $transactions
            ->where('transaction_type', 'deposit_masuk')
            ->sum('total_amount');

        $totalPembayaranHutang = $transactions
            ->where('transaction_type', 'pembayaran_hutang')
            ->sum('total_amount');

        // Update or create report
        return MonthlyReport::updateOrCreate(
            [
                'santri_id' => $santri->id,
                'bulan' => $bulan,
                'tahun' => $tahun,
            ],
            [
                'total_pembelian' => $totalPembelian,
                'total_deposit' => $totalDeposit,
                'total_pembayaran_hutang' => $totalPembayaranHutang,
                'saldo_akhir' => $santri->saldo,
            ]
        );
    }

    /**
     * Generate monthly reports for all active santri
     */
    public function generateAllMonthlyReports(?int $bulan = null, ?int $tahun = null): int
    {
        $bulan = $bulan ?? date('n');
        $tahun = $tahun ?? date('Y');

        $santriList = Santri::where('is_active', true)->get();
        $count = 0;

        foreach ($santriList as $santri) {
            $this->generateMonthlyReport($santri, $bulan, $tahun);
            $count++;
        }

        return $count;
    }

    /**
     * Get daily report
     */
    public function getDailyReport($date = null): array
    {
        $date = $date ?? date('Y-m-d');

        $transactions = Transaction::whereDate('transaction_date', $date)->get();

        return [
            'date' => $date,
            'total_penjualan_cash' => $transactions->where('transaction_type', 'pembelian_cash')->sum('total_amount'),
            'total_penjualan_deposit' => $transactions->where('transaction_type', 'pembelian_deposit')->sum('total_amount'),
            'total_penjualan_hutang' => $transactions->where('transaction_type', 'pembelian_hutang')->sum('total_amount'),
            'total_deposit_masuk' => $transactions->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
            'total_pembayaran_hutang' => $transactions->where('transaction_type', 'pembayaran_hutang')->sum('total_amount'),
            'total_penarikan_saldo' => $transactions->where('transaction_type', 'penarikan_saldo')->sum('total_amount'),
            'jumlah_transaksi' => $transactions->count(),
        ];
    }

    /**
     * Get santri with debt list
     */
    public function getSantriWithDebt()
    {
        return Santri::where('saldo', '<', 0)
            ->where('is_active', true)
            ->orderBy('saldo', 'asc')
            ->get()
            ->map(function ($santri) {
                return [
                    'santri' => $santri,
                    'hutang' => abs($santri->saldo),
                    'batas_hutang' => $santri->batas_hutang,
                    'percentage' => $santri->batas_hutang > 0
                        ? (abs($santri->saldo) / $santri->batas_hutang) * 100
                        : 0,
                ];
            });
    }

    /**
     * Get product sales ranking
     */
    public function getTopProducts($startDate = null, $endDate = null, $limit = 10)
    {
        $query = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->select(
                'products.id',
                'products.nama_produk',
                DB::raw('SUM(transaction_details.quantity) as total_qty'),
                DB::raw('SUM(transaction_details.subtotal) as total_sales')
            )
            ->groupBy('products.id', 'products.nama_produk')
            ->orderBy('total_qty', 'desc')
            ->limit($limit);

        if ($startDate) {
            $query->where('transactions.transaction_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('transactions.transaction_date', '<=', $endDate);
        }

        return $query->get();
    }

    /**
     * Get santri transaction history
     */
    public function getSantriTransactionHistory(Santri $santri, $startDate = null, $endDate = null)
    {
        $query = Transaction::where('santri_id', $santri->id)
            ->with(['details.product', 'kasir'])
            ->orderBy('transaction_date', 'desc');

        if ($startDate) {
            $query->where('transaction_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('transaction_date', '<=', $endDate);
        }

        return $query->get();
    }

    /**
     * Get financial summary
     */
    public function getFinancialSummary($startDate = null, $endDate = null): array
    {
        $startDate = $startDate ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $endDate ?? now()->format('Y-m-d');

        // 1. Transactions Income in period
        $transactionsQuery = Transaction::whereBetween('transaction_date', [$startDate, $endDate]);

        $salesIncome = abs((clone $transactionsQuery)->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount'));
        $salesCount = (clone $transactionsQuery)->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->count();

        $depositIncome = (clone $transactionsQuery)->where('transaction_type', 'deposit_masuk')->sum('total_amount');
        $depositCount = (clone $transactionsQuery)->where('transaction_type', 'deposit_masuk')->count();

        $debtPaymentIncome = (clone $transactionsQuery)->where('transaction_type', 'pembayaran_hutang')->sum('total_amount');

        // Total cash-in during period
        $totalIncome = $salesIncome + $depositIncome + $debtPaymentIncome;

        // 2. Global state (Current Health) - These don't usually filter by date as they are "current"
        $currentTotalDeposit = Santri::where('saldo', '>', 0)->sum('saldo');
        $currentTotalDebt = abs(Santri::where('saldo', '<', 0)->sum('saldo'));
        $debtCount = Santri::where('saldo', '<', 0)->count();
        $activeSantri = Santri::where('is_active', true)->count();

        // 3. Top Products for the period
        $topProducts = $this->getTopProducts($startDate, $endDate, 5);

        return [
            // New keys (Reporting)
            'total_income' => $totalIncome,
            'total_expense' => 0,
            'sales_income' => $salesIncome,
            'sales_count' => $salesCount,
            'deposit_income' => $depositIncome,
            'deposit_count' => $depositCount,
            'active_santri' => $activeSantri,
            'total_debt' => $currentTotalDebt, // Global
            'debt_count' => $debtCount,
            'top_products' => $topProducts,

            // Old keys (Dashboard Compatibility)
            'santri_aktif' => $activeSantri,
            'total_deposit' => $currentTotalDeposit,
            'total_hutang' => $currentTotalDebt,
            'net_cash' => $currentTotalDeposit - $currentTotalDebt,
        ];
    }
}
