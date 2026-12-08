<x-app-layout>
    <style>
        * {
            max-width: 100%;
        }

        .info-card {
            background: white;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .info-label {
            font-size: 0.75rem;
            color: #6c757d;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 0.9rem;
            font-weight: 600;
            color: #212529;
        }
    </style>

    <div class="container-fluid px-3 py-3">
        <!-- Info Card -->
        <div class="info-card">
            <div class="info-label">Laporan Hari Ini</div>
            <div class="info-value">Total Omset : Rp
                {{ number_format($todayReport['total_penjualan_cash'] + $todayReport['total_penjualan_deposit'] + $todayReport['total_penjualan_hutang'], 0, ',', '.') }}
            </div>
        </div>

        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-box">
                <i class="bi bi-people-fill"></i>
                <div class="value">{{ $financial['santri_aktif'] }}</div>
                <div class="label">Santri Aktif</div>
            </div>
            <div class="stat-box">
                <i class="bi bi-calendar-check"></i>
                <div class="value">{{ $todayReport['jumlah_transaksi'] }}</div>
                <div class="label">Transaksi</div>
            </div>
            <div class="stat-box">
                <i class="bi bi-clock-history"></i>
                <div class="value">{{ $pendingApprovals }}</div>
                <div class="label">Pending</div>
            </div>
        </div>

        <!-- Menu Grid -->
        <div class="menu-grid">
            <a href="{{ route('transactions.purchase.form') }}" class="menu-item">
                <i class="bi bi-cart-fill" style="color: #dc3545;"></i>
                <div class="menu-label">Penjualan</div>
            </a>
            <a href="{{ route('transactions.deposit.form') }}" class="menu-item">
                <i class="bi bi-wallet2" style="color: #0d6efd;"></i>
                <div class="menu-label">Deposit</div>
            </a>
            <a href="{{ route('reports.index') }}" class="menu-item">
                <i class="bi bi-file-earmark-text-fill" style="color: #fd7e14;"></i>
                <div class="menu-label">Laporan</div>
            </a>
            <a href="{{ route('santri.index') }}" class="menu-item">
                <i class="bi bi-people-fill" style="color: #dc3545;"></i>
                <div class="menu-label">Santri</div>
            </a>
            <a href="{{ route('products.index') }}" class="menu-item">
                <i class="bi bi-box-seam-fill" style="color: #ffc107;"></i>
                <div class="menu-label">Produk</div>
            </a>
            @if(Auth::user()->role === 'admin')
                <a href="{{ route('approval.index') }}" class="menu-item" style="position: relative;">
                    <i class="bi bi-check-circle-fill" style="color: #198754;"></i>
                    <div class="menu-label">Approval</div>
                    @if($pendingApprovals > 0)
                        <span class="position-absolute top-0 end-0 translate-middle badge rounded-pill bg-danger"
                            style="font-size: 0.6rem;">
                            {{ $pendingApprovals }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('settings.index') }}" class="menu-item">
                    <i class="bi bi-gear-fill" style="color: #0dcaf0;"></i>
                    <div class="menu-label">Settings</div>
                </a>
                <a href="{{ route('profile.edit') }}" class="menu-item">
                    <i class="bi bi-person-circle" style="color: #6c757d;"></i>
                    <div class="menu-label">Profile</div>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="menu-item"
                    onclick="event.preventDefault(); this.submit();" style="cursor: pointer; position: relative;">
                    @csrf
                    <i class="bi bi-box-arrow-right" style="color: #dc3545;"></i>
                    <div class="menu-label">Logout</div>
                </form>
            @else
                <a href="{{ route('profile.edit') }}" class="menu-item">
                    <i class="bi bi-person-circle" style="color: #0dcaf0;"></i>
                    <div class="menu-label">Profile</div>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="menu-item"
                    onclick="event.preventDefault(); this.submit();" style="cursor: pointer; position: relative;">
                    @csrf
                    <i class="bi bi-box-arrow-right" style="color: #dc3545;"></i>
                    <div class="menu-label">Logout</div>
                </form>
            @endif
        </div>

        <!-- Quick Stats -->
        <div class="card-modern">
            <div class="card-body">
                <h6 class="fw-bold mb-3" style="font-size: 0.9rem;">Ringkasan Keuangan</h6>
                <div class="row g-2">
                    <div class="col-6">
                        <div style="background: #e8f5e9; padding: 12px; border-radius: 10px; text-align: center;">
                            <div style="font-size: 0.7rem; color: #66bb6a; margin-bottom: 4px;">Total Deposit</div>
                            <div style="font-size: 1rem; font-weight: 700; color: #2e7d32;">
                                {{ number_format($financial['total_deposit'] / 1000000, 1) }}jt
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div style="background: #ffebee; padding: 12px; border-radius: 10px; text-align: center;">
                            <div style="font-size: 0.7rem; color: #ef5350; margin-bottom: 4px;">Total Hutang</div>
                            <div style="font-size: 1rem; font-weight: 700; color: #c62828;">
                                {{ number_format($financial['total_hutang'] / 1000000, 1) }}jt
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        @if($recentTransactions->isNotEmpty())
            <div class="card-modern">
                <div class="card-body">
                    <h6 class="fw-bold mb-3" style="font-size: 0.9rem;">
                        <i class="bi bi-clock-history me-1"></i>Transaksi Terbaru
                    </h6>
                    @foreach($recentTransactions->take(5) as $trx)
                            <div class="d-flex align-items-center py-2 border-bottom">
                                <div class="flex-grow-1">
                                    <div style="font-size: 0.85rem; font-weight: 600; color: #212529;">
                                        {{ $trx->santri->nama ?? '-' }}</div>
                                    <div style="font-size: 0.7rem; color: #6c757d;">
                                        <code
                                            style="font-size: 0.7rem; color: #6366f1;">{{ substr($trx->transaction_code, -6) }}</code>
                                        •
                                        {{ $trx->transaction_date->format('d/m H:i') }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div style="font-size: 0.8rem; font-weight: 600; color: #212529;">
                                        Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                                    </div>
                                    <span class="badge" style="font-size: 0.65rem; background: {{
                        str_contains($trx->transaction_type, 'deposit') ? '#28a745' :
                        (str_contains($trx->transaction_type, 'hutang') ? '#ffc107' : '#007bff')
                                    }};">
                                        {{ ucfirst(str_replace(['pembelian_', '_'], ['', ' '], $trx->transaction_type)) }}
                                    </span>
                                </div>
                            </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>