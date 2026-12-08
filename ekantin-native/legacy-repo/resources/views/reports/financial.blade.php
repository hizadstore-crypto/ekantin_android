<x-app-layout>
    <style>
        * {
            box-sizing: border-box;
        }

        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .summary-title {
            font-size: 0.75rem;
            color: #6c757d;
            margin-bottom: 4px;
            text-transform: uppercase;
            font-weight: 600;
        }

        .summary-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: #212529;
        }

        .filter-box {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }

        .stat-box {
            background: white;
            padding: 14px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .stat-label {
            font-size: 0.7rem;
            color: #6c757d;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .text-success {
            color: #198754;
        }

        .text-danger {
            color: #dc3545;
        }

        .text-warning {
            color: #ffc107;
        }

        .text-info {
            color: #0dcaf0;
        }
    </style>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">
        <!-- Filter -->
        <div class="filter-box">
            <form action="{{ route('reports.financial') }}" method="GET" id="filterForm">
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" style="font-size: 0.75rem;">Dari Tanggal</label>
                        <input type="date" name="start_date" class="form-control form-control-sm"
                            value="{{ request('start_date', now()->startOfMonth()->format('Y-m-d')) }}"
                            style="font-size: 0.8rem;">
                    </div>
                    <div class="col-6">
                        <label class="form-label" style="font-size: 0.75rem;">Sampai Tanggal</label>
                        <input type="date" name="end_date" class="form-control form-control-sm"
                            value="{{ request('end_date', now()->format('Y-m-d')) }}" style="font-size: 0.8rem;">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm w-100"
                            style="background: #ffc107; color: #212529; font-weight: 600; border-radius: 8px;">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="summary-card" style="background: linear-gradient(135deg, #198754 0%, #20c997 100%); color: white;">
            <div class="summary-title" style="color: rgba(255,255,255,0.9);">Total Pemasukan</div>
            <div class="summary-value" style="color: white;">Rp
                {{ number_format($summary['total_income'] ?? 0, 0, ',', '.') }}</div>
            <small style="font-size: 0.7rem; opacity: 0.9;">
                <i class="bi bi-calendar-range"></i>
                {{ request('start_date', now()->startOfMonth()->format('d/m/Y')) }} -
                {{ request('end_date', now()->format('d/m/Y')) }}
            </small>
        </div>

        <div class="summary-card" style="background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); color: white;">
            <div class="summary-title" style="color: rgba(255,255,255,0.9);">Total Pengeluaran</div>
            <div class="summary-value" style="color: white;">Rp
                {{ number_format($summary['total_expense'] ?? 0, 0, ',', '.') }}</div>
            <small style="font-size: 0.7rem; opacity: 0.9;">
                <i class="bi bi-arrow-down-circle"></i> Operational expenses
            </small>
        </div>

        <div class="summary-card" style="background: linear-gradient(135deg, #0d6efd 0%, #6f42c1 100%); color: white;">
            <div class="summary-title" style="color: rgba(255,255,255,0.9);">Saldo Bersih</div>
            <div class="summary-value" style="color: white;">Rp
                {{ number_format(($summary['total_income'] ?? 0) - ($summary['total_expense'] ?? 0), 0, ',', '.') }}
            </div>
            <small style="font-size: 0.7rem; opacity: 0.9;">
                <i class="bi bi-wallet2"></i> Net balance
            </small>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-label"><i class="bi bi-cart-check"></i> Penjualan</div>
                <div class="stat-value text-success">Rp {{ number_format($summary['sales_income'] ?? 0, 0, ',', '.') }}
                </div>
                <small style="font-size: 0.65rem; color: #6c757d;">{{ $summary['sales_count'] ?? 0 }} transaksi</small>
            </div>

            <div class="stat-box">
                <div class="stat-label"><i class="bi bi-wallet"></i> Deposit</div>
                <div class="stat-value text-info">Rp {{ number_format($summary['deposit_income'] ?? 0, 0, ',', '.') }}
                </div>
                <small style="font-size: 0.65rem; color: #6c757d;">{{ $summary['deposit_count'] ?? 0 }}
                    transaksi</small>
            </div>

            <div class="stat-box">
                <div class="stat-label"><i class="bi bi-people"></i> Santri Aktif</div>
                <div class="stat-value text-warning">{{ $summary['active_santri'] ?? 0 }}</div>
                <small style="font-size: 0.65rem; color: #6c757d;">Total santri</small>
            </div>

            <div class="stat-box">
                <div class="stat-label"><i class="bi bi-exclamation-triangle"></i> Total Hutang</div>
                <div class="stat-value text-danger">Rp {{ number_format($summary['total_debt'] ?? 0, 0, ',', '.') }}
                </div>
                <small style="font-size: 0.65rem; color: #6c757d;">{{ $summary['debt_count'] ?? 0 }} santri</small>
            </div>
        </div>

        <!-- Export Button -->
        <div class="mt-3 mb-4">
            <a href="{{ route('reports.financial') }}?start_date={{ request('start_date', now()->startOfMonth()->format('Y-m-d')) }}&end_date={{ request('end_date', now()->format('Y-m-d')) }}&export=pdf"
                class="btn btn-danger w-100" style="border-radius: 8px; font-weight: 600;">
                <i class="bi bi-file-earmark-pdf"></i> Download PDF
            </a>
        </div>
    </div>
</x-app-layout>