<x-app-layout>
    <x-slot name="header">Laporan Bulanan</x-slot>

    <div class="container-fluid">
        <!-- Month Filter -->
        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('reports.monthly') }}" method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Bulan</label>
                        <select name="month" class="form-select" required>
                            @for($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ request('month', date('m')) == $i ? 'selected' : '' }}>
                                    {{ DateTime::createFromFormat('!m', $i)->format('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tahun</label>
                        <select name="year" class="form-select" required>
                            @for($y = date('Y'); $y >= date('Y') - 5; $y--)
                                <option value="{{ $y }}" {{ request('year', date('Y')) == $y ? 'selected' : '' }}>
                                    {{ $y }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>
                    </div>
                    <div class="col-md-3 text-end">
                        <label class="form-label">&nbsp;</label>
                        <a href="{{ route('reports.monthly.pdf', ['month' => request('month', date('m')), 'year' => request('year', date('Y'))]) }}"
                            class="btn btn-success d-block" target="_blank">
                            <i class="bi bi-file-pdf"></i> Cetak PDF
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Monthly Summary -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6>Total Transaksi</h6>
                        <h3>{{ $report->total_transactions ?? 0 }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6>Total Pemasukan</h6>
                        <h3>Rp {{ number_format($report->total_income ?? 0, 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6>Total Pengeluaran</h6>
                        <h3>Rp {{ number_format($report->total_outcome ?? 0, 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>Saldo Bersih</h6>
                        <h3>Rp
                            {{ number_format(($report->total_income ?? 0) - ($report->total_outcome ?? 0), 0, ',', '.') }}
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Stats -->
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-muted">Total Deposit</h6>
                        <h4 class="text-success">Rp {{ number_format($report->total_deposit ?? 0, 0, ',', '.') }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-muted">Total Penjualan</h6>
                        <h4 class="text-info">Rp {{ number_format($report->total_sales ?? 0, 0, ',', '.') }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-muted">Hutang Tertunggak</h6>
                        <h4 class="text-danger">Rp {{ number_format($report->outstanding_debt ?? 0, 0, ',', '.') }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Breakdown -->
        <div class="card mb-3">
            <div class="card-header">
                <h5>Breakdown Harian</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal</th>
                                <th>Transaksi</th>
                                <th>Deposit</th>
                                <th>Penjualan</th>
                                <th>Pembayaran</th>
                                <th>Penarikan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($daily_breakdown ?? [] as $day)
                                <tr>
                                    <td>{{ is_array($day) ? $day['date'] : $day->date }}</td>
                                    <td>{{ is_array($day) ? $day['count'] : $day->count }}</td>
                                    <td>Rp
                                        {{ number_format(is_array($day) ? $day['deposit'] : $day->deposit, 0, ',', '.') }}
                                    </td>
                                    <td>Rp {{ number_format(is_array($day) ? $day['sales'] : $day->sales, 0, ',', '.') }}
                                    </td>
                                    <td>Rp
                                        {{ number_format(is_array($day) ? $day['payment'] : $day->payment, 0, ',', '.') }}
                                    </td>
                                    <td>Rp
                                        {{ number_format(is_array($day) ? $day['withdrawal'] : $day->withdrawal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Tidak ada data</td>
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

                .btn,
                .card-header,
                nav,
                .no-print {
                    display: none !important;
                }

                .card {
                    border: none !important;
                    box-shadow: none !important;
                }
            }
        </style>
    @endpush
</x-app-layout>