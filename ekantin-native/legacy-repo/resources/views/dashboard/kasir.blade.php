<x-app-layout>
    <style>
        .quick-action {
            background: white;
            border-radius: 12px;
            padding: 16px 12px;
            text-align: center;
            text-decoration: none;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            transition: transform 0.2s;
            display: block;
        }
        
        .quick-action:active {
            transform: scale(0.95);
        }
        
        .quick-action i {
            font-size: 2rem;
            margin-bottom: 6px;
            display: block;
        }
        
        .quick-action-label {
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .summary-card {
            background: white;
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.8rem;
        }
        
        .summary-row:last-child {
            border-bottom: none;
        }
        
        .summary-value {
            font-weight: 700;
        }
        
        .transaction-card {
            background: white;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }
        
        .tx-type {
            font-size: 0.65rem;
            padding: 3px 8px;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .santri-card {
            background: white;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }
    </style>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">
        
        <!-- Quick Actions Grid -->
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 16px;">
            <a href="{{ route('transactions.purchase.form') }}" class="quick-action" style="background: linear-gradient(135deg, #0d6efd 0%, #6f42c1 100%); color: white;">
                <i class="bi bi-cart-plus"></i>
                <div class="quick-action-label">Pembelian</div>
            </a>
            
            <a href="{{ route('transactions.deposit.form') }}" class="quick-action" style="background: linear-gradient(135deg, #198754 0%, #20c997 100%); color: white;">
                <i class="bi bi-cash-coin"></i>
                <div class="quick-action-label">Deposit</div>
            </a>
            
            <a href="{{ route('transactions.payment.form') }}" class="quick-action" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: #212529;">
                <i class="bi bi-wallet2"></i>
                <div class="quick-action-label">Bayar Hutang</div>
            </a>
            
            <a href="{{ route('transactions.withdrawal.form') }}" class="quick-action" style="background: linear-gradient(135deg, #0dcaf0 0%, #6610f2 100%); color: white;">
                <i class="bi bi-cash-stack"></i>
                <div class="quick-action-label">Tarik Saldo</div>
            </a>
        </div>

        <!-- Today's Summary -->
        <div class="summary-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <div style="font-size: 0.9rem; font-weight: 700;">
                    <i class="bi bi-calendar-check text-primary"></i> Ringkasan Hari Ini
                </div>
                <div style="font-size: 0.7rem; color: #6c757d;">{{ date('d M Y') }}</div>
            </div>
            
            @if($todayReport['jumlah_transaksi'] > 0)
            <div class="summary-row">
                <span>Penjualan Cash</span>
                <span class="summary-value text-success">Rp {{ number_format($todayReport['total_penjualan_cash'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Penjualan Deposit</span>
                <span class="summary-value text-info">Rp {{ number_format($todayReport['total_penjualan_deposit'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Penjualan Hutang</span>
                <span class="summary-value text-warning">Rp {{ number_format($todayReport['total_penjualan_hutang'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Deposit Masuk</span>
                <span class="summary-value text-success">Rp {{ number_format($todayReport['total_deposit_masuk'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Pembayaran Hutang</span>
                <span class="summary-value text-primary">Rp {{ number_format($todayReport['total_pembayaran_hutang'], 0, ',', '.') }}</span>
            </div>
            <div class="summary-row">
                <span>Total Transaksi</span>
                <span class="summary-value">{{ $todayReport['jumlah_transaksi'] }} transaksi</span>
            </div>
            @else
            <div class="text-center py-3" style="color: #999;">
                <i class="bi bi-receipt" style="font-size: 2rem; opacity: 0.3;"></i>
                <p style="font-size: 0.8rem; margin-top: 8px; margin-bottom: 0;">Belum ada transaksi hari ini</p>
            </div>
            @endif
        </div>

        <!-- Recent Transactions -->
        <div class="summary-card">
            <div style="font-size: 0.9rem; font-weight: 700; margin-bottom: 12px;">
                <i class="bi bi-clock-history text-warning"></i> Transaksi Terakhir
            </div>
            
            @if($recentTransactions->count() > 0)
                @foreach($recentTransactions->take(10) as $tx)
                <div class="transaction-card">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="flex-grow-1">
                            <div style="font-size: 0.85rem; font-weight: 600;">{{ $tx->santri->nama ?? 'N/A' }}</div>
                            <div style="font-size: 0.7rem; color: #6c757d;">
                                {{ $tx->transaction_date->format('d M Y, H:i') }}
                            </div>
                        </div>
                        <span class="tx-type {{ $tx->transaction_type == 'deposit' ? 'bg-success text-white' : ($tx->transaction_type == 'pembayaran_hutang' ? 'bg-warning text-dark' : 'bg-primary text-white') }}">
                            {{ $tx->transaction_type == 'deposit' ? 'Deposit' : ($tx->transaction_type == 'pembayaran_hutang' ? 'Bayar' : 'Beli') }}
                        </span>
                    </div>
                    <div style="font-size: 0.9rem; font-weight: 700; color: {{ in_array($tx->transaction_type, ['deposit', 'pembayaran_hutang']) ? '#198754' : '#0d6efd' }};">
                        Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                    </div>
                </div>
                @endforeach
            @else
                <div class="text-center py-3" style="color: #999;">
                    <i class="bi bi-inbox" style="font-size: 2rem; opacity: 0.3;"></i>
                    <p style="font-size: 0.8rem; margin-top: 8px; margin-bottom: 0;">Tidak ada transaksi</p>
                </div>
            @endif
        </div>

        <!-- High Deposit Santri -->
        <div class="summary-card">
            <div style="font-size: 0.9rem; font-weight: 700; margin-bottom: 12px;">
                <i class="bi bi-trophy text-success"></i> Santri Deposit Tertinggi
            </div>
            
            @foreach($santriHighDeposit->take(5) as $santri)
            <div class="santri-card" style="border-left: 3px solid #198754;">
                <div class="d-flex justify-content-between">
                    <div>
                        <div style="font-size: 0.85rem; font-weight: 600;">{{ $santri->nama }}</div>
                        <div style="font-size: 0.7rem; color: #6c757d;">{{ $santri->kelas_kamar }}</div>
                    </div>
                    <div class="text-end">
                        <div style="font-size: 0.9rem; font-weight: 700; color: #198754;">
                            Rp {{ number_format($santri->saldo, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- High Debt Santri -->
        @if($santriHighDebt->count() > 0)
        <div class="summary-card">
            <div style="font-size: 0.9rem; font-weight: 700; margin-bottom: 12px;">
                <i class="bi bi-exclamation-triangle text-danger"></i> Santri Hutang Tertinggi
            </div>
            
            @foreach($santriHighDebt->take(5) as $santri)
            <div class="santri-card" style="border-left: 3px solid #dc3545;">
                <div class="d-flex justify-content-between">
                    <div>
                        <div style="font-size: 0.85rem; font-weight: 600;">{{ $santri->nama }}</div>
                        <div style="font-size: 0.7rem; color: #6c757d;">{{ $santri->kelas_kamar }}</div>
                    </div>
                    <div class="text-end">
                        <div style="font-size: 0.9rem; font-weight: 700; color: #dc3545;">
                            -Rp {{ number_format(abs($santri->saldo), 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</x-app-layout>
