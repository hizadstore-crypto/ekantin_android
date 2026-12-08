<x-app-layout>
    <x-slot name="header">Dashboard Pengurus</x-slot>

    <div class="container-fluid">
        <!-- Statistics Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h6 class="card-title">Santri Aktif</h6>
                        <h3>{{ $financial['santri_aktif'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h6 class="card-title">Total Deposit</h6>
                        <h3>Rp {{ number_format($financial['total_deposit'], 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-danger">
                    <div class="card-body">
                        <h6 class="card-title">Total Hutang</h6>
                        <h3>Rp {{ number_format($financial['total_hutang'], 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-info">
                    <div class="card-body">
                        <h6 class="card-title">Penjualan Bulan Ini</h6>
                        <h3>Rp {{ number_format($monthlySales, 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Approvals -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Santri Menunggu Approval</h5>
                <a href="{{ route('approval.index') }}" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                @if($pendingApprovals->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nomor Induk</th>
                                    <th>Nama</th>
                                    <th>Kelas/Kamar</th>
                                    <th>Saldo</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($pendingApprovals->take(5) as $santri)
                                    <tr>
                                        <td>{{ $santri->nomor_induk }}</td>
                                        <td>{{ $santri->nama }}</td>
                                        <td>{{ $santri->kelas_kamar }}</td>
                                        <td>Rp {{ number_format($santri->saldo, 0, ',', '.') }}</td>
                                        <td>
                                            <a href="{{ route('approval.approve.form', $santri) }}" class="btn btn-sm btn-success">Approve</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">Tidak ada santri menunggu approval</p>
                @endif
            </div>
        </div>

        <!-- Santri with Debt -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Santri Berhutang (Top 10)</h5>
                <a href="{{ route('reports.debt') }}" class="btn btn-sm btn-danger">Lihat Laporan</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Hutang</th>
                                <th>Batas</th>
                                <th>Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($santriWithDebt->take(10) as $item)
                                <tr>
                                    <td>{{ $item['santri']->nama }}</td>
                                    <td>Rp {{ number_format($item['hutang'], 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($item['batas_hutang'], 0, ',', '.') }}</td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar {{ $item['percentage'] >= 80 ? 'bg-danger' : 'bg-warning' }}"
                                                 style="width: {{ min($item['percentage'], 100) }}%">
                                                {{ number_format($item['percentage'], 0) }}%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
