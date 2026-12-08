<x-app-layout>
    <x-slot name="header">Laporan Harian</x-slot>

    <div class="container-fluid">
        <!-- Date Filter -->
        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('reports.daily') }}" method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="date" class="form-control"
                               value="{{ request('date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>
                    </div>
                    <div class="col-md-5 text-end">
                        <label class="form-label">&nbsp;</label>
                        <a href="{{ route('reports.daily.pdf', ['date' => request('date', date('Y-m-d'))]) }}" class="btn btn-success d-block" target="_blank">
                            <i class="bi bi-file-pdf"></i> Cetak PDF
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6>Total Transaksi</h6>
                        <h3>{{ $summary['total_transactions'] ?? 0 }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6>Total Pemasukan</h6>
                        <h3>Rp {{ number_format($summary['total_income'] ?? 0, 0, ',', '.') }}</h3>
                        <small>Deposit + Penjualan + Pembayaran</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6>Total Pengeluaran</h6>
                        <h3>Rp {{ number_format($summary['total_outcome'] ?? 0, 0, ',', '.') }}</h3>
                        <small>Penarikan Saldo</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>Saldo Bersih</h6>
                        <h3>Rp {{ number_format(($summary['total_income'] ?? 0) - ($summary['total_outcome'] ?? 0), 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Breakdown by Transaction Type -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Ringkasan Per Jenis Transaksi</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Jenis</th>
                                    <th>Jumlah</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(['deposit', 'pembelian', 'pembayaran_hutang', 'penarikan'] as $type)
                                <tr>
                                    <td>{{ ucwords(str_replace('_', ' ', $type)) }}</td>
                                    <td>{{ $breakdown[$type]['count'] ?? 0 }} transaksi</td>
                                    <td class="fw-bold">Rp {{ number_format($breakdown[$type]['total'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Metode Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Metode</th>
                                    <th>Jumlah</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(['cash', 'deposit', 'hutang'] as $method)
                                <tr>
                                    <td>{{ strtoupper($method) }}</td>
                                    <td>{{ $payment_methods[$method]['count'] ?? 0 }} transaksi</td>
                                    <td class="fw-bold">Rp {{ number_format($payment_methods[$method]['total'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction Details -->
        <div class="card">
            <div class="card-header">
                <h5>Detail Transaksi</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead class="table-dark">
                            <tr>
                                <th>Waktu</th>
                                <th>ID</th>
                                <th>Santri</th>
                                <th>Jenis</th>
                                <th>Metode</th>
                                <th>Jumlah</th>
                                <th>Kasir</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions ?? [] as $transaction)
                            <tr>
                                <td>{{ $transaction->created_at->format('H:i:s') }}</td>
                                <td><code>#{{ $transaction->id }}</code></td>
                                <td>{{ $transaction->santri->nama }}</td>
                                <td>
                                    <span class="badge bg-secondary">{{ ucfirst($transaction->transaction_type) }}</span>
                                </td>
                                <td>{{ $transaction->payment_method ? strtoupper($transaction->payment_method) : '-' }}</td>
                                <td class="fw-bold">Rp {{ number_format(abs($transaction->total_amount), 0, ',', '.') }}</td>
                                <td>{{ $transaction->kasir->name ?? 'N/A' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Tidak ada transaksi</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('styles')
    <style>
        @media print {
            .btn, .card-header, nav, .no-print { display: none !important; }
            .card { border: none !important; box-shadow: none !important; }
        }
    </style>
    @endpush
</x-app-layout>
