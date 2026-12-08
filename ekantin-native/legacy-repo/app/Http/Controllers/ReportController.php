<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\Transaction;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;

class ReportController extends Controller
{
    protected $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Reports index / menu page
     */
    public function index()
    {
        return view('reports.index');
    }

    /**
     * Daily report
     */
    public function daily(Request $request)
    {
        $date = $request->get('date', date('Y-m-d'));

        $transactions = Transaction::with(['santri', 'kasir'])
            ->whereDate('transaction_date', $date)
            ->orderBy('transaction_date', 'desc')
            ->get();

        // Calculate summary
        $summary = [
            'total_transactions' => $transactions->count(),
            'total_income' => $transactions->whereIn('transaction_type', ['deposit_masuk', 'pembelian_cash', 'pembayaran_hutang'])->sum('total_amount'),
            'total_outcome' => abs($transactions->where('transaction_type', 'penarikan_saldo')->sum('total_amount')),
        ];

        // Breakdown by type
        $breakdown = [
            'deposit' => [
                'count' => $transactions->where('transaction_type', 'deposit_masuk')->count(),
                'total' => $transactions->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
            ],
            'pembelian' => [
                'count' => $transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->count(),
                'total' => abs($transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount')),
            ],
            'pembayaran_hutang' => [
                'count' => $transactions->where('transaction_type', 'pembayaran_hutang')->count(),
                'total' => $transactions->where('transaction_type', 'pembayaran_hutang')->sum('total_amount'),
            ],
            'penarikan' => [
                'count' => $transactions->where('transaction_type', 'penarikan_saldo')->count(),
                'total' => abs($transactions->where('transaction_type', 'penarikan_saldo')->sum('total_amount')),
            ],
        ];

        // Payment methods
        $payment_methods = [
            'cash' => [
                'count' => $transactions->where('payment_method', 'cash')->count(),
                'total' => abs($transactions->where('payment_method', 'cash')->sum('total_amount')),
            ],
            'deposit' => [
                'count' => $transactions->where('payment_method', 'deposit')->count(),
                'total' => abs($transactions->where('payment_method', 'deposit')->sum('total_amount')),
            ],
            'hutang' => [
                'count' => $transactions->where('payment_method', 'hutang')->count(),
                'total' => abs($transactions->where('payment_method', 'hutang')->sum('total_amount')),
            ],
        ];

        return view('reports.daily', compact('date', 'transactions', 'summary', 'breakdown', 'payment_methods'));
    }

    /**
     * Print/Download PDF for daily report
     */
    public function dailyPdf(Request $request)
    {
        $date = $request->get('date', date('Y-m-d'));

        $transactions = Transaction::with(['santri', 'kasir'])
            ->whereDate('transaction_date', $date)
            ->orderBy('transaction_date', 'desc')
            ->get();

        // Calculate summary
        $summary = [
            'total_transactions' => $transactions->count(),
            'total_income' => $transactions->whereIn('transaction_type', ['deposit_masuk', 'pembelian_cash', 'pembayaran_hutang'])->sum('total_amount'),
            'total_outcome' => abs($transactions->where('transaction_type', 'penarikan_saldo')->sum('total_amount')),
        ];

        // Breakdown by type
        $breakdown = [
            'deposit' => [
                'count' => $transactions->where('transaction_type', 'deposit_masuk')->count(),
                'total' => $transactions->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
            ],
            'pembelian' => [
                'count' => $transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->count(),
                'total' => abs($transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount')),
            ],
            'pembayaran_hutang' => [
                'count' => $transactions->where('transaction_type', 'pembayaran_hutang')->count(),
                'total' => $transactions->where('transaction_type', 'pembayaran_hutang')->sum('total_amount'),
            ],
            'penarikan' => [
                'count' => $transactions->where('transaction_type', 'penarikan_saldo')->count(),
                'total' => abs($transactions->where('transaction_type', 'penarikan_saldo')->sum('total_amount')),
            ],
        ];

        // Payment methods
        $payment_methods = [
            'cash' => [
                'count' => $transactions->where('payment_method', 'cash')->count(),
                'total' => abs($transactions->where('payment_method', 'cash')->sum('total_amount')),
            ],
            'deposit' => [
                'count' => $transactions->where('payment_method', 'deposit')->count(),
                'total' => abs($transactions->where('payment_method', 'deposit')->sum('total_amount')),
            ],
            'hutang' => [
                'count' => $transactions->where('payment_method', 'hutang')->count(),
                'total' => abs($transactions->where('payment_method', 'hutang')->sum('total_amount')),
            ],
        ];

        $pdf = Pdf::loadView('reports.daily-pdf', compact('date', 'transactions', 'summary', 'breakdown', 'payment_methods'))
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $filename = 'Laporan_Harian_' . date('Ymd', strtotime($date)) . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Monthly report
     */
    public function monthly(Request $request)
    {
        $month = $request->get('month', date('m'));
        $year = $request->get('year', date('Y'));

        $transactions = Transaction::whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->with(['santri', 'kasir'])
            ->orderBy('transaction_date', 'desc')
            ->get();

        $report = (object) [
            'total_transactions' => $transactions->count(),
            'total_income' => $transactions->whereIn('transaction_type', ['deposit_masuk', 'pembelian_cash', 'pembayaran_hutang'])->sum('total_amount'),
            'total_outcome' => abs($transactions->where('transaction_type', 'penarikan_saldo')->sum('total_amount')),
            'total_deposit' => $transactions->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
            'total_sales' => abs($transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount')),
            'outstanding_debt' => Santri::where('saldo', '<', 0)->sum('saldo') * -1,
        ];

        // Daily breakdown
        $daily_breakdown = $transactions->groupBy(function ($item) {
            return $item->transaction_date->format('Y-m-d');
        })->map(function ($items, $date) {
            return [
                'date' => date('d/m/Y', strtotime($date)),
                'count' => $items->count(),
                'deposit' => $items->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
                'sales' => abs($items->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount')),
                'payment' => $items->where('transaction_type', 'pembayaran_hutang')->sum('total_amount'),
                'withdrawal' => abs($items->where('transaction_type', 'penarikan_saldo')->sum('total_amount')),
            ];
        })->values();

        // Top products
        $top_products = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->whereMonth('transactions.transaction_date', $month)
            ->whereYear('transactions.transaction_date', $year)
            ->whereIn('transactions.transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
            ->select(
                'products.nama_produk as nama',
                DB::raw('SUM(transaction_details.quantity) as quantity'),
                DB::raw('SUM(transaction_details.subtotal) as total')
            )
            ->groupBy('products.id', 'products.nama_produk')
            ->orderBy('quantity', 'desc')
            ->limit(10)
            ->get();

        return view('reports.monthly', compact('report', 'daily_breakdown', 'top_products', 'month', 'year'));
    }

    /**
     * Print/Download PDF for monthly report
     */
    public function monthlyPdf(Request $request)
    {
        $month = $request->get('month', date('m'));
        $year = $request->get('year', date('Y'));

        $period = DateTime::createFromFormat('!m', $month)->format('F') . ' ' . $year;

        // Get report data
        $report = (object) [
            'total_transactions' => 0,
            'total_income' => 0,
            'total_outcome' => 0,
            'total_deposit' => 0,
            'total_sales' => 0,
            'outstanding_debt' => 0,
        ];

        $transactions = Transaction::whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->with(['santri', 'kasir'])
            ->orderBy('transaction_date', 'desc')
            ->get();

        $report->total_transactions = $transactions->count();
        $report->total_income = $transactions->whereIn('transaction_type', ['deposit_masuk', 'pembelian_cash', 'pembayaran_hutang'])->sum('total_amount');
        $report->total_outcome = abs($transactions->where('transaction_type', 'penarikan_saldo')->sum('total_amount'));
        $report->total_deposit = $transactions->where('transaction_type', 'deposit_masuk')->sum('total_amount');
        $report->total_sales = abs($transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount'));
        $report->outstanding_debt = Santri::where('saldo', '<', 0)->sum('saldo') * -1;

        // Daily breakdown
        $daily_breakdown = $transactions->groupBy(function ($item) {
            return $item->transaction_date->format('Y-m-d');
        })->map(function ($items, $date) {
            return [
                'date' => date('d/m/Y', strtotime($date)),
                'count' => $items->count(),
                'deposit' => $items->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
                'sales' => abs($items->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount')),
                'payment' => $items->where('transaction_type', 'pembayaran_hutang')->sum('total_amount'),
                'withdrawal' => abs($items->where('transaction_type', 'penarikan_saldo')->sum('total_amount')),
            ];
        })->values();

        // Top products
        $top_products = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->whereMonth('transactions.transaction_date', $month)
            ->whereYear('transactions.transaction_date', $year)
            ->whereIn('transactions.transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
            ->select(
                'products.nama_produk as nama',
                DB::raw('SUM(transaction_details.quantity) as quantity'),
                DB::raw('SUM(transaction_details.subtotal) as total')
            )
            ->groupBy('products.id', 'products.nama_produk')
            ->orderBy('quantity', 'desc')
            ->limit(10)
            ->get();

        $pdf = Pdf::loadView('reports.monthly-pdf', compact('report', 'period', 'daily_breakdown', 'top_products'))
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $filename = 'Laporan_Bulanan_' . $year . sprintf('%02d', $month) . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Per-santri report
     */
    public function perSantri(Request $request)
    {
        $santriId = $request->get('santri_id');
        $startDate = $request->get('start_date', date('Y-m-d'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        $santri = null;
        $transactions = collect();
        $summary = null;
        $startingBalance = 0;

        if ($santriId) {
            $santri = Santri::findOrFail($santriId);

            // 1. Calculate Starting Balance (last transaction before startDate)
            $lastTrxBefore = $santri->transactions()
                ->where('transaction_date', '<', $startDate)
                ->latest('transaction_date')
                ->latest('id')
                ->first();

            $startingBalance = $lastTrxBefore ? $lastTrxBefore->saldo_sesudah : 0;

            // 2. Get Transaction in period
            $transactions = $santri->transactions()
                ->with(['details.product'])
                ->whereBetween('transaction_date', [$startDate, $endDate])
                ->oldest('transaction_date')
                ->oldest('id')
                ->get();

            // 3. Calculate Summary for the period
            $summary = [
                'total_transactions' => $transactions->count(),
                'total_deposit' => $transactions->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
                'total_purchase' => abs($transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount')),
                'total_payment' => $transactions->where('transaction_type', 'pembayaran_hutang')->sum('total_amount'),
            ];
        }

        $all_santri = Santri::where('is_active', true)->orderBy('nama')->get();

        return view('reports.per-santri', compact('santri', 'transactions', 'summary', 'all_santri', 'startingBalance'));
    }

    /**
     * Print/Download PDF laporan per santri
     */
    public function perSantriPdf(Request $request)
    {
        $santriId = $request->get('santri_id');
        $startDate = $request->get('start_date', date('Y-m-d'));
        $endDate = $request->get('end_date', date('Y-m-d'));

        if (!$santriId) {
            return redirect()->back()->with('error', 'Pilih santri terlebih dahulu');
        }

        $santri = Santri::findOrFail($santriId);

        // 1. Calculate Starting Balance
        $lastTrxBefore = $santri->transactions()
            ->where('transaction_date', '<', $startDate)
            ->latest('transaction_date')
            ->latest('id')
            ->first();

        $startingBalance = $lastTrxBefore ? $lastTrxBefore->saldo_sesudah : 0;

        // 2. Get Transactions in period
        $transactions = $santri->transactions()
            ->with(['details.product'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->oldest('transaction_date')
            ->oldest('id')
            ->get();

        // 3. Calculate Summary
        $summary = [
            'total_transactions' => $transactions->count(),
            'total_deposit' => $transactions->where('transaction_type', 'deposit_masuk')->sum('total_amount'),
            'total_purchase' => abs($transactions->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])->sum('total_amount')),
            'total_payment' => $transactions->where('transaction_type', 'pembayaran_hutang')->sum('total_amount'),
        ];

        $periodLabel = \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');

        $pdf = Pdf::loadView('reports.per-santri-pdf', compact('santri', 'transactions', 'summary', 'periodLabel', 'startingBalance'))
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $filename = 'Laporan_' . $santri->nomor_induk . '_' . now()->format('YmdHis') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Debt report
     */
    public function debt(Request $request)
    {
        $kelas = $request->get('kelas');
        $min_hutang = $request->get('min_hutang', 0);

        $query = Santri::where('saldo', '<', 0)
            ->where('is_active', true);

        if ($kelas) {
            $query->where('kelas_kamar', $kelas);
        }

        if ($min_hutang > 0) {
            $query->whereRaw('ABS(saldo) >= ?', [$min_hutang]);
        }

        $santri_hutang = $query->orderByRaw('ABS(saldo) DESC')->paginate(20)->withQueryString();

        // Get kelas list for filter
        $kelas_list = Santri::where('is_active', true)
            ->distinct()
            ->orderBy('kelas_kamar')
            ->pluck('kelas_kamar');

        // Calculate summary
        $summary = [
            'total_santri' => $santri_hutang->total(),
            'total_hutang' => Santri::where('saldo', '<', 0)
                ->where('is_active', true)
                ->when($kelas, fn($q) => $q->where('kelas_kamar', $kelas))
                ->when($min_hutang > 0, fn($q) => $q->whereRaw('ABS(saldo) >= ?', [$min_hutang]))
                ->get()
                ->sum(fn($s) => abs($s->saldo)),
            'avg_hutang' => $santri_hutang->count() > 0
                ? $santri_hutang->avg(fn($s) => abs($s->saldo))
                : 0,
            'approaching_limit' => $santri_hutang->filter(function ($s) {
                $percentage = $s->batas_hutang > 0 ? (abs($s->saldo) / $s->batas_hutang * 100) : 0;
                return $percentage >= 80;
            })->count(),
        ];

        return view('reports.debt', compact('santri_hutang', 'summary', 'kelas_list'));
    }

    /**
     * Print/Download PDF for debt report
     */
    public function debtPdf(Request $request)
    {
        $kelas = $request->get('kelas');
        $min_hutang = $request->get('min_hutang', 0);

        $query = Santri::where('saldo', '<', 0)
            ->where('is_active', true);

        if ($kelas) {
            $query->where('kelas_kamar', $kelas);
        }

        if ($min_hutang > 0) {
            $query->whereRaw('ABS(saldo) >= ?', [$min_hutang]);
        }

        $santri_hutang = $query->orderByRaw('ABS(saldo) DESC')->get();

        // Calculate summary
        $summary = [
            'total_santri' => $santri_hutang->count(),
            'total_hutang' => $santri_hutang->sum(function ($s) {
                return abs($s->saldo);
            }),
            'avg_hutang' => $santri_hutang->count() > 0 ? $santri_hutang->avg(function ($s) {
                return abs($s->saldo);
            }) : 0,
            'approaching_limit' => $santri_hutang->filter(function ($s) {
                $percentage = $s->batas_hutang > 0 ? (abs($s->saldo) / $s->batas_hutang * 100) : 0;
                return $percentage >= 80;
            })->count(),
        ];

        $pdf = Pdf::loadView('reports.debt-pdf', compact('santri_hutang', 'summary'))
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $filename = 'Laporan_Hutang_' . now()->format('YmdHis') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Top products report
     */
    public function topProducts(Request $request)
    {
        $period = $request->get('period', 'today');
        $kategori = $request->get('kategori');
        $limit = $request->get('limit', 10);

        // Determine date range based on period
        $query = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->select(
                'products.id',
                'products.kode_produk',
                'products.nama_produk',
                'products.kategori',
                'products.harga',
                DB::raw('SUM(transaction_details.quantity) as total_quantity'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->whereIn('transactions.transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang']);

        // Apply period filter
        switch ($period) {
            case 'today':
                $query->whereDate('transactions.created_at', today());
                break;
            case 'week':
                $query->whereBetween('transactions.created_at', [now()->startOfWeek(), now()->endOfWeek()]);
                break;
            case 'month':
                $query->whereMonth('transactions.created_at', now()->month)
                    ->whereYear('transactions.created_at', now()->year);
                break;
            case 'year':
                $query->whereYear('transactions.created_at', now()->year);
                break;
        }

        // Apply category filter
        if ($kategori) {
            $query->where('products.kategori', $kategori);
        }

        $top_products = $query->groupBy('products.id', 'products.kode_produk', 'products.nama_produk', 'products.kategori', 'products.harga')
            ->orderBy('total_quantity', 'desc')
            ->limit($limit)
            ->get();

        // Calculate summary
        $summary = [
            'total_products_sold' => $top_products->sum('total_quantity'),
            'total_revenue' => $top_products->sum('total_revenue'),
            'total_transactions' => DB::table('transactions')
                ->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
                ->when($period == 'today', fn($q) => $q->whereDate('created_at', today()))
                ->when($period == 'week', fn($q) => $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]))
                ->when($period == 'month', fn($q) => $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year))
                ->when($period == 'year', fn($q) => $q->whereYear('created_at', now()->year))
                ->count(),
            'unique_products' => $top_products->count(),
        ];

        // Category breakdown
        $category_breakdown = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->select(
                'products.kategori',
                DB::raw('SUM(transaction_details.quantity) as quantity'),
                DB::raw('SUM(transaction_details.subtotal) as revenue')
            )
            ->whereIn('transactions.transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
            ->when($period == 'today', fn($q) => $q->whereDate('transactions.created_at', today()))
            ->when($period == 'week', fn($q) => $q->whereBetween('transactions.created_at', [now()->startOfWeek(), now()->endOfWeek()]))
            ->when($period == 'month', fn($q) => $q->whereMonth('transactions.created_at', now()->month)->whereYear('transactions.created_at', now()->year))
            ->when($period == 'year', fn($q) => $q->whereYear('transactions.created_at', now()->year))
            ->groupBy('products.kategori')
            ->get()
            ->mapWithKeys(function ($item) {
                return [
                    $item->kategori => [
                        'quantity' => $item->quantity,
                        'revenue' => $item->revenue
                    ]
                ];
            });

        return view('reports.top-products', compact('top_products', 'summary', 'category_breakdown'));
    }

    /**
     * Print/Download PDF for top products report
     */
    public function topProductsPdf(Request $request)
    {
        $period = $request->get('period', 'today');
        $kategori = $request->get('kategori');
        $limit = $request->get('limit', 10);

        // Period label
        $period_labels = [
            'today' => 'Hari Ini - ' . now()->format('d F Y'),
            'week' => 'Minggu Ini - ' . now()->startOfWeek()->format('d M') . ' s/d ' . now()->endOfWeek()->format('d M Y'),
            'month' => 'Bulan Ini - ' . now()->format('F Y'),
            'year' => 'Tahun Ini - ' . now()->format('Y'),
            'all' => 'Semua Waktu',
        ];
        $period_label = $period_labels[$period] ?? 'Semua Waktu';

        // Get top products
        $query = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->select(
                'products.id',
                'products.kode_produk',
                'products.nama_produk',
                'products.kategori',
                'products.harga',
                DB::raw('SUM(transaction_details.quantity) as total_quantity'),
                DB::raw('SUM(transaction_details.subtotal) as total_revenue')
            )
            ->whereIn('transactions.transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang']);

        // Apply period filter
        switch ($period) {
            case 'today':
                $query->whereDate('transactions.transaction_date', today());
                break;
            case 'week':
                $query->whereBetween('transactions.transaction_date', [now()->startOfWeek(), now()->endOfWeek()]);
                break;
            case 'month':
                $query->whereMonth('transactions.transaction_date', now()->month)
                    ->whereYear('transactions.transaction_date', now()->year);
                break;
            case 'year':
                $query->whereYear('transactions.transaction_date', now()->year);
                break;
        }

        // Apply category filter
        if ($kategori) {
            $query->where('products.kategori', $kategori);
        }

        $top_products = $query->groupBy('products.id', 'products.kode_produk', 'products.nama_produk', 'products.kategori', 'products.harga')
            ->orderBy('total_quantity', 'desc')
            ->limit($limit)
            ->get();

        // Calculate summary
        $summary = [
            'total_products_sold' => $top_products->sum('total_quantity'),
            'total_revenue' => $top_products->sum('total_revenue'),
            'total_transactions' => DB::table('transactions')
                ->whereIn('transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
                ->when($period == 'today', fn($q) => $q->whereDate('transaction_date', today()))
                ->when($period == 'week', fn($q) => $q->whereBetween('transaction_date', [now()->startOfWeek(), now()->endOfWeek()]))
                ->when($period == 'month', fn($q) => $q->whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year))
                ->when($period == 'year', fn($q) => $q->whereYear('transaction_date', now()->year))
                ->count(),
            'unique_products' => $top_products->count(),
        ];

        // Category breakdown
        $category_breakdown = DB::table('transaction_details')
            ->join('transactions', 'transaction_details.transaction_id', '=', 'transactions.id')
            ->join('products', 'transaction_details.product_id', '=', 'products.id')
            ->select(
                'products.kategori',
                DB::raw('SUM(transaction_details.quantity) as quantity'),
                DB::raw('SUM(transaction_details.subtotal) as revenue')
            )
            ->whereIn('transactions.transaction_type', ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang'])
            ->when($period == 'today', fn($q) => $q->whereDate('transactions.transaction_date', today()))
            ->when($period == 'week', fn($q) => $q->whereBetween('transactions.transaction_date', [now()->startOfWeek(), now()->endOfWeek()]))
            ->when($period == 'month', fn($q) => $q->whereMonth('transactions.transaction_date', now()->month)->whereYear('transactions.transaction_date', now()->year))
            ->when($period == 'year', fn($q) => $q->whereYear('transactions.transaction_date', now()->year))
            ->groupBy('products.kategori')
            ->get()
            ->mapWithKeys(function ($item) {
                return [
                    $item->kategori => [
                        'quantity' => $item->quantity,
                        'revenue' => $item->revenue
                    ]
                ];
            });

        $pdf = Pdf::loadView('reports.top-products-pdf', compact('top_products', 'summary', 'category_breakdown', 'period_label'))
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $filename = 'Laporan_Produk_Terlaris_' . now()->format('YmdHis') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Financial summary
     */
    public function financial(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $summary = $this->reportService->getFinancialSummary($startDate, $endDate);

        if ($request->get('export') === 'pdf') {
            $periodLabel = \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y');

            $pdf = Pdf::loadView('reports.financial-pdf', compact('summary', 'periodLabel'))
                ->setPaper('a4', 'portrait')
                ->setOption('isHtml5ParserEnabled', true)
                ->setOption('isRemoteEnabled', true);

            return $pdf->stream('Laporan_Keuangan_' . now()->format('YmdHis') . '.pdf');
        }

        return view('reports.financial', compact('summary'));
    }

    /**
     * Saldo report - all santri balances
     */
    public function saldo(Request $request)
    {
        $query = Santri::query();

        // Filter by status
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'positive':
                    $query->where('saldo', '>', 0);
                    break;
                case 'negative':
                    $query->where('saldo', '<', 0);
                    break;
                case 'zero':
                    $query->where('saldo', '=', 0);
                    break;
            }
        }

        // Filter by active status
        if ($request->filled('active')) {
            $query->where('is_active', $request->active);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nomor_induk', 'like', "%{$search}%")
                    ->orWhere('kelas_kamar', 'like', "%{$search}%");
            });
        }

        $santri = $query->orderBy('nama')->paginate(20)->withQueryString();

        // Summary
        $allSantri = Santri::query();
        if ($request->filled('active')) {
            $allSantri->where('is_active', $request->active);
        }

        $summary = [
            'total' => (clone $allSantri)->count(),
            'total_positive' => (clone $allSantri)->where('saldo', '>', 0)->sum('saldo'),
            'total_negative' => (clone $allSantri)->where('saldo', '<', 0)->sum('saldo'),
            'negative_count' => (clone $allSantri)->where('saldo', '<', 0)->count(),
        ];

        return view('reports.saldo', compact('santri', 'summary'));
    }

    /**
     * Saldo report PDF
     */
    public function saldoPdf(Request $request)
    {
        $query = Santri::query();

        // Apply same filters
        if ($request->filled('status')) {
            switch ($request->status) {
                case 'positive':
                    $query->where('saldo', '>', 0);
                    break;
                case 'negative':
                    $query->where('saldo', '<', 0);
                    break;
                case 'zero':
                    $query->where('saldo', '=', 0);
                    break;
            }
        }

        if ($request->filled('active')) {
            $query->where('is_active', $request->active);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nomor_induk', 'like', "%{$search}%")
                    ->orWhere('kelas_kamar', 'like', "%{$search}%");
            });
        }

        $santri = $query->orderBy('nama')->get();

        // Summary
        $allSantri = Santri::query();
        if ($request->filled('active')) {
            $allSantri->where('is_active', $request->active);
        }

        $summary = [
            'total' => (clone $allSantri)->count(),
            'total_positive' => (clone $allSantri)->where('saldo', '>', 0)->sum('saldo'),
            'total_negative' => (clone $allSantri)->where('saldo', '<', 0)->sum('saldo'),
            'negative_count' => (clone $allSantri)->where('saldo', '<', 0)->count(),
        ];

        $pdf = Pdf::loadView('reports.saldo-pdf', compact('santri', 'summary'))
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $filename = 'Laporan_Saldo_Santri_' . now()->format('YmdHis') . '.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Search santri for autocomplete
     */
    public function searchSantri(Request $request)
    {
        $query = $request->get('q');

        $santri = Santri::where('nama', 'like', "%{$query}%")
            ->orWhere('nomor_induk', 'like', "%{$query}%")
            ->orWhere('kelas_kamar', 'like', "%{$query}%")
            ->limit(10)
            ->get(['id', 'nomor_induk', 'nama', 'kelas_kamar']);

        return response()->json($santri);
    }
}
