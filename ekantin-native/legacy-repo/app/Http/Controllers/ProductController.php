<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Imports\ProductImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Product::query();

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('kode_produk', 'like', "%{$search}%")
                  ->orWhere('nama_produk', 'like', "%{$search}%");
            });
        }

        // Filter by kategori
        if ($request->has('kategori') && $request->kategori !== '') {
            $query->where('kategori', $request->kategori);
        }

        // Filter by status (stok)
        if ($request->has('status') && $request->status !== '') {
            if ($request->status === 'tersedia') {
                $query->where('stok', '>', 0);
            } else {
                $query->where('stok', '<=', 0);
            }
        }

        $products = $query->paginate(20)->appends($request->query());
        $categories = Product::distinct()->pluck('kategori');

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('products.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_produk' => 'required|unique:products,kode_produk|max:50',
            'nama_produk' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'stok' => 'nullable|integer|min:0',
            'kategori' => 'nullable|string|max:100',
        ]);

        Product::create($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        $product->load(['transactionDetails' => function($query) {
            $query->orderBy('created_at', 'desc')->limit(20);
        }]);

        return view('products.show', compact('product'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        return view('products.edit', compact('product'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'kode_produk' => 'required|max:50|unique:products,kode_produk,' . $product->id,
            'nama_produk' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0',
            'stok' => 'nullable|integer|min:0',
            'kategori' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
            'status' => 'nullable|string|in:tersedia,habis',
        ]);

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil dihapus');
    }

    /**
     * Search products (for AJAX)
     */
    public function search(Request $request)
    {
        $search = $request->get('q');

        $products = Product::where('is_active', true)
            ->where(function($query) use ($search) {
                $query->where('kode_produk', 'like', "%{$search}%")
                      ->orWhere('nama_produk', 'like', "%{$search}%");
            })
            ->limit(20)
            ->get(['id', 'kode_produk', 'nama_produk', 'harga', 'stok']);

        return response()->json($products);
    }

    /**
     * Import products from Excel file
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048'
        ], [
            'file.required' => 'File Excel wajib dipilih',
            'file.mimes' => 'File harus berformat Excel (.xlsx, .xls, atau .csv)',
            'file.max' => 'Ukuran file maksimal 2MB'
        ]);

        try {
            $import = new ProductImport();
            Excel::import($import, $request->file('file'));

            $imported = $import->imported;
            $skipped = $import->skipped;
            $failures = collect($import->failures());
            $errors = collect($import->errors());

            $total_failed = $skipped + $failures->count() + $errors->count();

            if ($imported > 0 && $total_failed > 0) {
                $message = "Import berhasil! {$imported} produk ditambahkan, {$total_failed} data dilewati (duplikat atau tidak valid).";
            } elseif ($imported > 0) {
                $message = "Import berhasil! {$imported} produk berhasil ditambahkan.";
            } else {
                $message = "Tidak ada produk baru yang ditambahkan. Semua data sudah terdaftar atau tidak valid.";
            }

            return redirect()->back()->with('success', $message);

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errorMessages = [];

            foreach ($failures as $failure) {
                $errorMessages[] = "Baris {$failure->row()}: " . implode(', ', $failure->errors());
            }

            return redirect()->back()->withErrors([
                'import' => 'Import gagal: ' . implode(' | ', array_slice($errorMessages, 0, 5))
            ]);

        } catch (\Exception $e) {
            Log::error('Import Product Error: ' . $e->getMessage());
            return redirect()->back()->withErrors([
                'import' => 'Import gagal: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Download template Excel untuk import produk
     */
    public function downloadTemplate()
    {
        $headers = [
            'kode_produk',
            'nama_produk',
            'harga',
            'stok',
            'kategori',
            'status'
        ];

        $exampleData = [
            [
                'PRD001',
                'Mie Instan',
                5000,
                100,
                'Makanan',
                'aktif'
            ],
            [
                'PRD002',
                'Air Mineral 600ml',
                3000,
                200,
                'Minuman',
                'aktif'
            ],
            [
                'PRD003',
                'Pensil 2B',
                2000,
                50,
                'Alat Tulis',
                'aktif'
            ]
        ];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers
        $sheet->fromArray($headers, null, 'A1');

        // Style header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);

        // Set example data
        $sheet->fromArray($exampleData, null, 'A2');

        // Auto size columns
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Add instructions sheet
        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Instruksi');

        $instructions = [
            ['INSTRUKSI IMPORT DATA PRODUK'],
            [''],
            ['1. Kolom yang WAJIB diisi:'],
            ['   - kode_produk: Kode unik produk (harus unik, tidak boleh duplikat)'],
            ['   - nama_produk: Nama produk'],
            [''],
            ['2. Kolom opsional:'],
            ['   - harga: Harga jual produk (angka, default 0)'],
            ['   - stok: Jumlah stok tersedia (angka, default 0)'],
            ['   - kategori: Kategori produk (Makanan, Minuman, Alat Tulis, dll)'],
            ['   - status: "aktif" atau "nonaktif" (default "aktif")'],
            [''],
            ['3. Catatan penting:'],
            ['   - Jangan ubah nama kolom pada baris pertama'],
            ['   - Data dengan kode produk yang sudah ada akan dilewati'],
            ['   - Format file: .xlsx, .xls, atau .csv'],
            ['   - Maksimal ukuran file: 2MB'],
            ['   - Harga dan stok harus berupa angka positif'],
        ];

        $instructionSheet->fromArray($instructions, null, 'A1');
        $instructionSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $instructionSheet->getColumnDimension('A')->setWidth(80);

        // Set active sheet to template
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $fileName = 'template_import_produk.xlsx';
        $temp_file = tempnam(sys_get_temp_dir(), $fileName);

        $writer->save($temp_file);

        return response()->download($temp_file, $fileName)->deleteFileAfterSend(true);
    }

    /**
     * Export products to PDF
     */
    public function exportPdf(Request $request)
    {
        $query = Product::query()->orderBy('kategori')->orderBy('nama_produk');

        // Apply same filters as index
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('kode_produk', 'like', "%{$search}%")
                  ->orWhere('nama_produk', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status')) {
            if ($request->status === 'tersedia') {
                $query->where('stok', '>', 0);
            } else {
                $query->where('stok', '<=', 0);
            }
        }

        $products = $query->get();
        $totalProducts = $products->count();
        $totalNilai = $products->sum(function($p) { return $p->harga * $p->stok; });

        $pdf = Pdf::loadView('products.pdf', compact('products', 'totalProducts', 'totalNilai'));
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('daftar-produk-' . date('Y-m-d') . '.pdf');
    }
}

