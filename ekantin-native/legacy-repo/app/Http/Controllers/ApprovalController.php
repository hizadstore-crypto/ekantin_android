<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\SantriApprovalHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    /**
     * Display list of santri yang perlu approval
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'belum_diizinkan');
        $search = $request->get('search');
        $kelasFilter = $request->get('kelas');

        $query = Santri::where('status_hutang', $status)
            ->where('is_active', true);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nomor_induk', 'like', "%{$search}%");
            });
        }

        if ($kelasFilter) {
            $query->where('kelas_kamar', $kelasFilter);
        }

        $santris = $query->paginate(20);

        // Get counts for tabs
        $countBelumDiizinkan = Santri::where('status_hutang', 'belum_diizinkan')->where('is_active', true)->count();
        $countDiizinkan = Santri::where('status_hutang', 'diizinkan')->where('is_active', true)->count();
        $countDiblokir = Santri::where('status_hutang', 'diblokir')->count();

        // Get unique kelas for filter
        $kelas = Santri::where('is_active', true)
            ->distinct()
            ->pluck('kelas_kamar')
            ->sort()
            ->values();

        return view('approval.index', compact(
            'santris',
            'status',
            'countBelumDiizinkan',
            'countDiizinkan',
            'countDiblokir',
            'kelas'
        ));
    }

    /**
     * Show approval form untuk santri
     */
    public function showApproveForm(Santri $santri)
    {
        return view('approval.approve', compact('santri'));
    }

    /**
     * Approve santri untuk berhutang
     */
    public function approve(Request $request, Santri $santri)
    {
        $validated = $request->validate([
            'batas_hutang' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $statusBefore = $santri->status_hutang;
            $batasHutangBefore = $santri->batas_hutang;

            // Update santri
            $santri->update([
                'status_hutang' => 'diizinkan',
                'batas_hutang' => $validated['batas_hutang'],
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            // Log approval history
            SantriApprovalHistory::create([
                'santri_id' => $santri->id,
                'action_type' => 'approved',
                'status_before' => $statusBefore,
                'status_after' => 'diizinkan',
                'batas_hutang_before' => $batasHutangBefore,
                'batas_hutang_after' => $validated['batas_hutang'],
                'approved_by' => auth()->id(),
                'keterangan' => $validated['keterangan'] ?? 'Disetujui untuk berhutang',
            ]);

            DB::commit();

            return redirect()->route('approval.index')
                ->with('success', "Santri {$santri->nama} berhasil disetujui untuk berhutang dengan batas Rp " . number_format($validated['batas_hutang'], 0, ',', '.'));

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show block form
     */
    public function showBlockForm(Santri $santri)
    {
        return view('approval.block', compact('santri'));
    }

    /**
     * Block santri dari berhutang
     */
    public function block(Request $request, Santri $santri)
    {
        $validated = $request->validate([
            'keterangan' => 'required|string',
        ]);

        DB::beginTransaction();

        try {
            $statusBefore = $santri->status_hutang;
            $batasHutangBefore = $santri->batas_hutang;

            // Update santri
            $santri->update([
                'status_hutang' => 'diblokir',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            // Log approval history
            SantriApprovalHistory::create([
                'santri_id' => $santri->id,
                'action_type' => 'blocked',
                'status_before' => $statusBefore,
                'status_after' => 'diblokir',
                'batas_hutang_before' => $batasHutangBefore,
                'batas_hutang_after' => $santri->batas_hutang,
                'approved_by' => auth()->id(),
                'keterangan' => $validated['keterangan'],
            ]);

            DB::commit();

            return redirect()->route('approval.index')
                ->with('success', "Santri {$santri->nama} berhasil diblokir");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show change limit form
     */
    public function showChangeLimitForm(Santri $santri)
    {
        return view('approval.change-limit', compact('santri'));
    }

    /**
     * Change batas hutang
     */
    public function changeLimit(Request $request, Santri $santri)
    {
        $validated = $request->validate([
            'batas_hutang' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $batasHutangBefore = $santri->batas_hutang;

            // Update batas hutang
            $santri->update([
                'batas_hutang' => $validated['batas_hutang'],
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            // Log approval history
            SantriApprovalHistory::create([
                'santri_id' => $santri->id,
                'action_type' => 'limit_changed',
                'status_before' => $santri->status_hutang,
                'status_after' => $santri->status_hutang,
                'batas_hutang_before' => $batasHutangBefore,
                'batas_hutang_after' => $validated['batas_hutang'],
                'approved_by' => auth()->id(),
                'keterangan' => $validated['keterangan'] ?? 'Perubahan batas hutang',
            ]);

            DB::commit();

            return redirect()->route('approval.index')
                ->with('success', "Batas hutang santri {$santri->nama} berhasil diubah menjadi Rp " . number_format($validated['batas_hutang'], 0, ',', '.'));

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Show approval history
     */
    public function history(Santri $santri)
    {
        $histories = SantriApprovalHistory::where('santri_id', $santri->id)
            ->with('approver')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('approval.history', compact('santri', 'histories'));
    }
}
