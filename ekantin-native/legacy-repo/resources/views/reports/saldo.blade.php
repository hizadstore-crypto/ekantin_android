<x-app-layout>
    <style>
        .filter-box {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 16px;
        }

        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 10px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .summary-label {
            font-size: 0.7rem;
            color: #6c757d;
            margin-bottom: 4px;
        }

        .summary-value {
            font-size: 1rem;
            font-weight: 700;
        }

        .santri-card {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .santri-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: #212529;
            margin-bottom: 2px;
        }

        .santri-info {
            font-size: 0.75rem;
            color: #6c757d;
            margin-bottom: 6px;
        }

        .saldo-amount {
            font-weight: 700;
            font-size: 1.1rem;
        }
    </style>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">
        <!-- Filter Box -->
        <div class="filter-box">
            <form action="{{ route('reports.saldo') }}" method="GET">
                <div class="row g-2">
                    <div class="col-6">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <option value="positive" {{ request('status') == 'positive' ? 'selected' : '' }}>Saldo Positif
                            </option>
                            <option value="negative" {{ request('status') == 'negative' ? 'selected' : '' }}>Saldo Minus
                            </option>
                            <option value="zero" {{ request('status') == 'zero' ? 'selected' : '' }}>Saldo Nol</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <select name="active" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            <option value="1" {{ request('active') == '1' ? 'selected' : '' }}>Aktif Saja</option>
                            <option value="0" {{ request('active') == '0' ? 'selected' : '' }}>Tidak Aktif</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <input type="text" name="search" class="form-control form-control-sm"
                            value="{{ request('search') }}" placeholder="Cari nama atau nomor induk...">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Summary -->
        <div class="summary-cards" style="grid-template-columns: repeat(4, 1fr);">
            <div class="summary-card">
                <div class="summary-label">Total Santri</div>
                <div class="summary-value" style="color: #0d6efd;">{{ $summary['total'] }}</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Saldo Positif</div>
                <div class="summary-value" style="color: #198754;">
                    Rp {{ number_format($summary['total_positive'], 0, ',', '.') }}
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Saldo Minus</div>
                <div class="summary-value" style="color: #dc3545;">
                    Rp {{ number_format(abs($summary['total_negative']), 0, ',', '.') }}
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Jml. Santri Minus</div>
                <div class="summary-value" style="color: #dc3545;">{{ $summary['negative_count'] }}</div>
            </div>
        </div>

        <!-- Export Button -->
        @if(Auth::user()->role !== 'kasir')
            <div class="mb-3">
                <a href="{{ route('reports.saldo.pdf', request()->all()) }}" class="btn btn-success btn-sm w-100"
                    target="_blank">
                    <i class="bi bi-file-pdf"></i> Cetak PDF
                </a>
            </div>
        @endif

        <!-- Santri List -->
        @forelse($santri as $item)
            <div class="santri-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="flex-grow-1">
                        <div class="santri-name">{{ $item->nama }}</div>
                        <div class="santri-info">
                            <i class="bi bi-card-text"></i> {{ $item->nomor_induk }} •
                            <i class="bi bi-door-open"></i> {{ $item->kelas_kamar }}
                        </div>
                    </div>
                    <span class="badge {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}" style="font-size: 0.65rem;">
                        {{ $item->is_active ? 'Aktif' : 'Non-Aktif' }}
                    </span>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <div class="saldo-amount" style="color: {{ $item->saldo >= 0 ? '#198754' : '#dc3545' }}">
                        Rp {{ number_format($item->saldo, 0, ',', '.') }}
                    </div>
                    @if($item->saldo < 0)
                        <div style="font-size: 0.7rem; color: #6c757d;">
                            Batas: Rp {{ number_format($item->batas_hutang, 0, ',', '.') }}
                        </div>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center py-5" style="color: #999;">
                <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                <p class="mt-3 mb-0">Tidak ada data santri</p>
            </div>
        @endforelse

        @if($santri->hasPages())
            <div class="d-flex justify-content-center mt-3">
                {{ $santri->links() }}
            </div>
        @endif
    </div>
</x-app-layout>