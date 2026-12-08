<x-app-layout>
    <x-slot name="header">Dashboard Kasir</x-slot>

    <div class="container-fluid">
        <!-- Quick Actions -->
        <div class="row g-2 g-md-3 mb-3 mb-md-4">
            <div class="col-6 col-md-3">
                <a href="{{ route('transactions.purchase.form') }}" class="text-decoration-none">
                    <div class="card text-white bg-primary h-100">
                        <div class="card-body text-center p-3">
                            <i class="bi bi-cart-plus" style="font-size: 2.5rem;"></i>
                            <h6 class="mt-2 mb-0">Pembelian</h6>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('transactions.deposit.form') }}" class="text-decoration-none">
                    <div class="card text-white bg-success h-100">
                        <div class="card-body text-center p-3">
                            <i class="bi bi-cash-coin" style="font-size: 2.5rem;"></i>
                            <h6 class="mt-2 mb-0">Deposit</h6>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('transactions.payment.form') }}" class="text-decoration-none">
                    <div class="card text-white bg-warning h-100">
                        <div class="card-body text-center p-3">
                            <i class="bi bi-wallet2" style="font-size: 2.5rem;"></i>
                            <h6 class="mt-2 mb-0">Bayar Hutang</h6>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('transactions.withdrawal.form') }}" class="text-decoration-none">
                    <div class="card text-white bg-info h-100">
                        <div class="card-body text-center p-3">
                            <i class="bi bi-cash-stack" style="font-size: 2.5rem;"></i>
                            <h6 class="mt-2 mb-0">Tarik Saldo</h6>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Today's Summary -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Ringkasan Hari Ini</h5>
                <small class="text-muted">{{ date('d M Y') }}</small>
            </div>
            <div class="card-body">
                @if($todayReport['jumlah_transaksi'] > 0)
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm">
                            <tr>
                                <td>Penjualan Cash</td>
                                <td class="text-end fw-bold">Rp {{ number_format($todayReport['total_penjualan_cash'], 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td>Penjualan Deposit</td>
                                <td class="text-end fw-bold">Rp {{ number_format($todayReport['total_penjualan_deposit'], 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td>Penjualan Hutang</td>
                                <td class="text-end fw-bold">Rp {{ number_format($todayReport['total_penjualan_hutang'], 0, ',', '.') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm">
                            <tr>
                                <td>Deposit Masuk</td>
                                <td class="text-end fw-bold">Rp {{ number_format($todayReport['total_deposit_masuk'], 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td>Pembayaran Hutang</td>
                                <td class="text-end fw-bold">Rp {{ number_format($todayReport['total_pembayaran_hutang'], 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td>Total Transaksi</td>
                                <td class="text-end fw-bold">{{ $todayReport['jumlah_transaksi'] }} transaksi</td>
                            </tr>
                        </table>
                    </div>
                </div>
                @else
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle"></i> Belum ada transaksi hari ini. Silakan mulai transaksi menggunakan menu di atas.
                </div>
                @endif
            </div>
        </div>

        <div class="row g-3">
            <!-- Recent Transactions -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Transaksi Terakhir Saya</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Santri</th>
                                        <th>Tipe</th>
                                        <th>Total</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentTransactions as $trx)
                                        <tr>
                                            <td>{{ $trx->santri->nama }}</td>
                                            <td><span class="badge bg-info">{{ str_replace('_', ' ', $trx->transaction_type) }}</span></td>
                                            <td>Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                                            <td>{{ $trx->transaction_date->format('H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Santri Lists -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Santri Deposit Tertinggi</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            @foreach($santriHighDeposit as $santri)
                                <div class="list-group-item d-flex justify-content-between">
                                    <span>{{ $santri->nama }}</span>
                                    <span class="badge bg-success">Rp {{ number_format($santri->saldo, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
