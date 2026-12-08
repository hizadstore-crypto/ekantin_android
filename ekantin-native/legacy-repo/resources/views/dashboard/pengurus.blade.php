<x-app-layout>
    <style>
        .info-card {
            background: white;
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }

        .stat-box {
            padding: 14px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }

        .stat-label {
            font-size: 0.7rem;
            margin-bottom: 4px;
            opacity: 0.9;
        }

        .stat-value {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .section-title {
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 10px;
            display: flex;
            justify-content: between;
            align-items: center;
        }

        .approval-card {
            background: white;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 8px;
            border-left: 3px solid #ffc107;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }

        .debt-card {
            background: white;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 8px;
            border-left: 3px solid #dc3545;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }

        .item-name {
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .item-detail {
            font-size: 0.7rem;
            color: #6c757d;
        }
    </style>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-box" style="background: linear-gradient(135deg, #0d6efd 0%, #6f42c1 100%); color: white;">
                <div class="stat-label">Santri Aktif</div>
                <div class="stat-value">{{ $financial['santri_aktif'] ?? 0 }}</div>
            </div>

            <div class="stat-box" style="background: linear-gradient(135deg, #198754 0%, #20c997 100%); color: white;">
                <div class="stat-label">Total Deposit</div>
                <div class="stat-value">Rp {{ number_format($financial['total_deposit'] ?? 0, 0, ',', '.') }}</div>
            </div>

            <div class="stat-box" style="background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); color: white;">
                <div class="stat-label">Total Hutang</div>
                <div class="stat-value">Rp {{ number_format($financial['total_hutang'] ?? 0, 0, ',', '.') }}</div>
            </div>

            <div class="stat-box" style="background: linear-gradient(135deg, #0dcaf0 0%, #6610f2 100%); color: white;">
                <div class="stat-label">Penjualan Bulan Ini</div>
                <div class="stat-value">Rp {{ number_format($monthlySales ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- Pending Approvals -->
        <div class="info-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="section-title mb-0">
                    <i class="bi bi-clock-history text-warning"></i> Menunggu Approval
                </div>
                <a href="{{ route('approval.index') }}" class="btn btn-sm" style="background: #ffc107; color: #212529; border-radius: 8px; font-size: 0.75rem; padding: 4px 10px;">
                    Lihat Semua
                </a>
            </div>

            @if($pendingApprovals->count() > 0)
                @foreach($pendingApprovals->take(5) as $santri)
                <div class="approval-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="item-name">{{ $santri->nama }}</div>
                            <div class="item-detail">
                                <i class="bi bi-card-text"></i> {{ $santri->nomor_induk }} •
                                <i class="bi bi-house-door"></i> {{ $santri->kelas_kamar }}
                            </div>
                            <div style="font-size: 0.75rem; color: #198754; font-weight: 600; margin-top: 3px;">
                                Saldo: Rp {{ number_format($santri->saldo, 0, ',', '.') }}
                            </div>
                        </div>
                        <a href="{{ route('approval.approve.form', $santri) }}" class="btn btn-sm btn-success" style="border-radius: 8px; font-size: 0.7rem;">
                            <i class="bi bi-check-circle"></i> Approve
                        </a>
                    </div>
                </div>
                @endforeach
            @else
                <div class="text-center py-3" style="color: #999;">
                    <i class="bi bi-check-circle" style="font-size: 2rem; opacity: 0.3;"></i>
                    <p style="font-size: 0.8rem; margin-top: 8px; margin-bottom: 0;">Tidak ada santri menunggu approval</p>
                </div>
            @endif
        </div>

        <!-- Santri Approaching Limit -->
        @if($santriApproachingLimit->count() > 0)
        <div class="info-card" style="border: 1px solid #fd7e14;">
            <div class="section-title" style="color: #fd7e14;">
                <i class="bi bi-exclamation-triangle-fill"></i> Mendekati Batas Hutang
            </div>
            @foreach($santriApproachingLimit->take(5) as $santri)
            <div class="debt-card" style="border-left-color: #fd7e14;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="item-name">{{ $santri->nama }}</div>
                        <div class="item-detail">{{ $santri->kelas_kamar }}</div>
                        <div style="font-size: 0.75rem; color: #dc3545; font-weight: 600; margin-top: 3px;">
                            Hutang: Rp {{ number_format(abs($santri->saldo), 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-end">
                        <div style="font-size: 0.7rem; color: #6c757d;">Batas</div>
                        <div style="font-size: 0.8rem; font-weight: 600;">Rp {{ number_format($santri->batas_hutang, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- Santri with Debt -->
        <div class="info-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="section-title mb-0">
                    <i class="bi bi-exclamation-circle text-danger"></i> Santri Berhutang
                </div>
                <a href="{{ route('reports.debt') }}" class="btn btn-sm btn-danger" style="border-radius: 8px; font-size: 0.75rem; padding: 4px 10px;">
                    Laporan
                </a>
            </div>

            @if($santriWithDebt->count() > 0)
                @foreach($santriWithDebt->take(10) as $item)
                <div class="debt-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="flex-grow-1">
                            <div class="item-name">{{ $item['santri']->nama }}</div>
                            <div class="item-detail">{{ $item['santri']->kelas_kamar }}</div>
                            <div style="font-size: 0.75rem; color: #dc3545; font-weight: 600; margin-top: 3px;">
                                Hutang: Rp {{ number_format($item['hutang'], 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="text-end">
                            <div style="font-size: 0.7rem; color: #6c757d;">Batas</div>
                            <div style="font-size: 0.8rem; font-weight: 600;">Rp {{ number_format($item['batas_hutang'], 0, ',', '.') }}</div>
                            @if($item['batas_hutang'] > 0)
                            <div style="font-size: 0.65rem; color: {{ $item['percentage'] > 80 ? '#dc3545' : '#ffc107' }};">
                                {{ number_format($item['percentage'], 0) }}%
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                <div class="text-center py-3" style="color: #999;">
                    <i class="bi bi-emoji-smile" style="font-size: 2rem; opacity: 0.3;"></i>
                    <p style="font-size: 0.8rem; margin-top: 8px; margin-bottom: 0;">Tidak ada santri yang berhutang</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
