<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\Transaction;
use App\Services\SaldoService;
use App\Services\TransactionService;
use App\Imports\SantriImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SantriController extends Controller
{
    protected $saldoService;

    public function __construct(SaldoService $saldoService)
    {
        $this->saldoService = $saldoService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Santri::query()->with('approvedBy');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nomor_induk', 'like', "%{$search}%")
                  ->orWhere('nama', 'like', "%{$search}%")
                  ->orWhere('kelas_kamar', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status !== '') {
            $query->where('is_active', $request->status);
        }

        $santri = $query->paginate(20)->appends($request->query());

        return view('santri.index', compact('santri'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('santri.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nomor_induk' => 'required|unique:santri,nomor_induk|max:50',
            'nama' => 'required|string|max:255',
            'kelas_kamar' => 'required|string|max:100',
            'nama_orang_tua' => 'required|string|max:255',
            'no_hp_orang_tua' => 'required|string|max:20',
            'saldo' => 'nullable|numeric',
        ]);

        DB::beginTransaction();
        try {
            // Create santri with initial saldo
            $santri = Santri::create([
                'nomor_induk' => $validated['nomor_induk'],
                'nama' => $validated['nama'],
                'kelas_kamar' => $validated['kelas_kamar'],
                'nama_orang_tua' => $validated['nama_orang_tua'],
                'no_hp_orang_tua' => $validated['no_hp_orang_tua'],
                'saldo' => $validated['saldo'] ?? 0,
            ]);

            // Create initial balance transaction if saldo != 0
            if (!empty($validated['saldo']) && $validated['saldo'] != 0) {
                $transactionType = $validated['saldo'] > 0 ? 'deposit_masuk' : 'pembelian_hutang';

                Transaction::create([
                    'transaction_code' => 'SALDO-AWAL-' . $santri->nomor_induk,
                    'santri_id' => $santri->id,
                    'kasir_id' => auth()->id(),
                    'transaction_type' => $transactionType,
                    'payment_method' => 'cash',
                    'total_amount' => $validated['saldo'],
                    'saldo_sebelum' => 0,
                    'saldo_sesudah' => $validated['saldo'],
                    'keterangan' => 'Saldo Awal Santri',
                    'transaction_date' => '1900-01-01 00:00:00',
                ]);
            }

            DB::commit();

            return redirect()->route('santri.index')
                ->with('success', 'Data santri berhasil ditambahkan');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal menambahkan santri: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Santri $santri)
    {
        $santri->load(['transactions' => function($query) {
            $query->orderBy('transaction_date', 'desc')->limit(10);
        }, 'transactions.kasir', 'approvedBy']);

        $saldoInfo = $this->saldoService->getSaldoInfo($santri);

        return view('santri.show', compact('santri', 'saldoInfo'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Santri $santri)
    {
        return view('santri.edit', compact('santri'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Santri $santri)
    {
        $validated = $request->validate([
            'nomor_induk' => 'required|max:50|unique:santri,nomor_induk,' . $santri->id,
            'nama' => 'required|string|max:255',
            'kelas_kamar' => 'required|string|max:100',
            'nama_orang_tua' => 'required|string|max:255',
            'no_hp_orang_tua' => 'required|string|max:20',
            'is_active' => 'required|boolean',
            'saldo' => 'required|numeric',
        ]);

        $santri->update($validated);

        return redirect()->route('santri.index')
            ->with('success', 'Data santri berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Santri $santri)
    {
        $santri->delete();

        return redirect()->route('santri.index')
            ->with('success', 'Data santri berhasil dihapus');
    }

    /**
     * Search santri (for AJAX)
     */
    public function search(Request $request)
    {
        $search = $request->get('q');

        $santri = Santri::where('is_active', true)
            ->where(function($query) use ($search) {
                $query->where('nomor_induk', 'like', "%{$search}%")
                      ->orWhere('nama', 'like', "%{$search}%");
            })
            ->limit(10)
            ->get(['id', 'nomor_induk', 'nama', 'kelas_kamar', 'saldo', 'status_hutang']);

        return response()->json($santri);
    }

    /**
     * Import santri from Excel file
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
            $import = new SantriImport();
            Excel::import($import, $request->file('file'));

            $imported = $import->imported;
            $skipped = $import->skipped;
            $failures = collect($import->failures());
            $errors = collect($import->errors());

            $total_failed = $skipped + $failures->count() + $errors->count();

            // Debug: Log detail
            Log::info('Import Summary', [
                'imported' => $imported,
                'skipped' => $skipped,
                'failures' => $failures->count(),
                'errors' => $errors->count(),
            ]);

            if ($imported > 0 && $total_failed > 0) {
                $message = "Import berhasil! {$imported} data ditambahkan, {$total_failed} data dilewati (duplikat atau tidak valid).";
            } elseif ($imported > 0) {
                $message = "Import berhasil! {$imported} data santri berhasil ditambahkan.";
            } else {
                $message = "Tidak ada data baru yang ditambahkan. Semua data sudah terdaftar atau tidak valid.";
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
            Log::error('Import Error: ' . $e->getMessage());
            return redirect()->back()->withErrors([
                'import' => 'Import gagal: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Download template Excel untuk import santri
     */
    public function downloadTemplate()
    {
        $headers = [
            'nomor_induk',
            'nama',
            'kelas_kamar',
            'nama_orang_tua',
            'no_hp_orang_tua',
            'saldo',
            'status_hutang',
            'batas_hutang',
            'status'
        ];

        $exampleData = [
            [
                '2024001',
                'Ahmad Fauzi',
                'VII-A',
                'Bapak Ahmad',
                '081234567890',
                50000,
                'diizinkan',
                100000,
                'aktif'
            ],
            [
                '2024002',
                'Fatimah Azzahra',
                'VIII-B',
                'Ibu Siti',
                '081234567891',
                75000,
                'belum_diizinkan',
                0,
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
        $sheet->getStyle('A1:I1')->applyFromArray($headerStyle);

        // Set example data
        $sheet->fromArray($exampleData, null, 'A2');

        // Auto size columns
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Add instructions sheet
        $instructionSheet = $spreadsheet->createSheet();
        $instructionSheet->setTitle('Instruksi');

        $instructions = [
            ['INSTRUKSI IMPORT DATA SANTRI'],
            [''],
            ['1. Kolom yang WAJIB diisi:'],
            ['   - nomor_induk: Nomor induk santri (harus unik)'],
            ['   - nama: Nama lengkap santri'],
            [''],
            ['2. Kolom opsional:'],
            ['   - kelas_kamar: Kelas/Kamar santri'],
            ['   - nama_orang_tua: Nama orang tua/wali'],
            ['   - no_hp_orang_tua: Nomor HP orang tua/wali'],
            ['   - saldo: Saldo awal (default 0)'],
            ['   - status_hutang: "diizinkan", "belum_diizinkan", atau "diblokir" (default "belum_diizinkan")'],
            ['   - batas_hutang: Batas maksimal hutang (default 0)'],
            ['   - status: "aktif" atau "nonaktif" (default "aktif")'],
            [''],
            ['3. Catatan penting:'],
            ['   - Jangan ubah nama kolom pada baris pertama'],
            ['   - Data dengan nomor induk yang sudah ada akan dilewati'],
            ['   - Format file: .xlsx, .xls, atau .csv'],
            ['   - Maksimal ukuran file: 2MB'],
        ];

        $instructionSheet->fromArray($instructions, null, 'A1');
        $instructionSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $instructionSheet->getColumnDimension('A')->setWidth(80);

        // Set active sheet to template
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        $fileName = 'template_import_santri.xlsx';
        $temp_file = tempnam(sys_get_temp_dir(), $fileName);

        $writer->save($temp_file);

        return response()->download($temp_file, $fileName)->deleteFileAfterSend(true);
    }
}
