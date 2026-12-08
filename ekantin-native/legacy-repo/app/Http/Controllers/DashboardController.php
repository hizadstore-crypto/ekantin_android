<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\Transaction;
use App\Models\Product;
use App\Services\ReportService;
use App\Services\SaldoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected $reportService;
    protected $saldoService;

    public function __construct(ReportService $reportService, SaldoService $saldoService)
    {
        $this->reportService = $reportService;
        $this->saldoService = $saldoService;
    }

    /**
     * Main dashboard router based on role
     */
    public function index()
    {
        $user = auth()->user();

        return match($user->role) {
            'admin' => $this->adminDashboard(),
            'pengurus' => $this->pengurusDashboard(),
            'kasir' => $this->kasirDashboard(),
            default => abort(403)
        };
    }

    /**
     * Admin Dashboard
     */
    protected function adminDashboard()
    {
        $financial = $this->reportService->getFinancialSummary();
        $todayReport = $this->reportService->getDailyReport();

        $recentTransactions = Transaction::with(['santri', 'kasir'])
            ->orderBy('transaction_date', 'desc')
            ->limit(10)
            ->get();

        $pendingApprovals = Santri::where('status_hutang', 'belum_diizinkan')
            ->where('is_active', true)
            ->count();

        $santriApproachingLimit = Santri::where('status_hutang', 'diizinkan')
            ->where('is_active', true)
            ->where('saldo', '<', 0)
            ->get()
            ->filter(function($santri) {
                return $this->saldoService->isApproachingLimit($santri);
            });

        // Top selling products today
        $topProducts = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->whereDate('transactions.transaction_date', today())
            ->whereIn('transactions.transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
            ->select(
                'products.nama_produk',
                DB::raw('SUM(transaction_details.quantity) as total_terjual'),
                DB::raw('SUM(transaction_details.subtotal) as total_penjualan')
            )
            ->groupBy('products.id', 'products.nama_produk')
            ->orderBy('total_terjual', 'desc')
            ->limit(5)
            ->get();

        return view('dashboard.admin', compact(
            'financial',
            'todayReport',
            'recentTransactions',
            'pendingApprovals',
            'santriApproachingLimit',
            'topProducts'
        ));
    }

    /**
     * Pengurus Dashboard
     */
    protected function pengurusDashboard()
    {
        $financial = $this->reportService->getFinancialSummary();

        $pendingApprovals = Santri::where('status_hutang', 'belum_diizinkan')
            ->where('is_active', true)
            ->with('approvedBy')
            ->get();

        $santriWithDebt = $this->reportService->getSantriWithDebt();

        $santriApproachingLimit = Santri::where('status_hutang', 'diizinkan')
            ->where('is_active', true)
            ->where('saldo', '<', 0)
            ->get()
            ->filter(function($santri) {
                return $this->saldoService->isApproachingLimit($santri);
            });

        $monthlySales = Transaction::whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
            ->whereMonth('transaction_date', date('m'))
            ->whereYear('transaction_date', date('Y'))
            ->sum('total_amount');

        return view('dashboard.pengurus', compact(
            'financial',
            'pendingApprovals',
            'santriWithDebt',
            'santriApproachingLimit',
            'monthlySales'
        ));
    }

    /**
     * Kasir Dashboard
     */
    protected function kasirDashboard()
    {
        $todayReport = $this->reportService->getDailyReport();

        $recentTransactions = Transaction::with(['santri'])
            ->where('kasir_id', auth()->id())
            ->orderBy('transaction_date', 'desc')
            ->limit(10)
            ->get();

        $santriHighDeposit = Santri::where('is_active', true)
            ->where('saldo', '>', 0)
            ->orderBy('saldo', 'desc')
            ->limit(10)
            ->get();

        $santriHighDebt = Santri::where('is_active', true)
            ->where('saldo', '<', 0)
            ->orderBy('saldo', 'asc')
            ->limit(10)
            ->get();

        return view('dashboard.kasir', compact(
            'todayReport',
            'recentTransactions',
            'santriHighDeposit',
            'santriHighDebt'
        ));
    }
}
