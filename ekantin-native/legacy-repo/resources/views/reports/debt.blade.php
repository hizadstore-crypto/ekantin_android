<x-app-layout>
    <x-slot name="header">Laporan Hutang Santri</x-slot>

    <div class="container-fluid">
        <!-- Filter -->
        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('reports.debt') }}" method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Filter Kelas</label>
                        <select name="kelas" class="form-select">
                            <option value="">Semua Kelas</option>
                            @foreach($kelas_list ?? [] as $k)
                                <option value="{{ $k }}" {{ request('kelas') == $k ? 'selected' : '' }}>{{ $k }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Minimal Hutang</label>
                        <input type="number" name="min_hutang" class="form-control"
                            value="{{ request('min_hutang', 0) }}" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block">
                            <i class="bi bi-search"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-3 text-end">
                        <label class="form-label">&nbsp;</label>
                        <a href="{{ route('reports.debt.pdf', ['kelas' => request('kelas'), 'min_hutang' => request('min_hutang', 0)]) }}"
                            class="btn btn-success d-block" target="_blank">
                            <i class="bi bi-file-pdf"></i> Cetak PDF
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <h6>Total Santri Berhutang</h6>
                        <h3>{{ $summary['total_santri'] ?? 0 }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6>Total Hutang</h6>
                        <h3>Rp {{ number_format($summary['total_hutang'] ?? 0, 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>Rata-rata Hutang</h6>
                        <h3>Rp {{ number_format($summary['avg_hutang'] ?? 0, 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-secondary text-white">
                    <div class="card-body">
                        <h6>Mendekati Limit</h6>
                        <h3>{{ $summary['approaching_limit'] ?? 0 }}</h3>
                        <small>≥80% batas</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Debt List -->
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h5>Daftar Santri Berhutang</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>No. Induk</th>
                                <th>Nama Santri</th>
                                <th>Kelas/Kamar</th>
                                <th>Total Hutang</th>
                                <th>Batas Hutang</th>
                                <th>Persentase</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($santri_hutang ?? [] as $index => $santri)
                                @php
                                    $hutang = abs($santri->saldo);
                                    $percentage = $santri->batas_hutang > 0 ? ($hutang / $santri->batas_hutang * 100) : 0;
                                    $badgeClass = $percentage >= 80 ? 'bg-danger' : ($percentage >= 50 ? 'bg-warning' : 'bg-info');
                                @endphp
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td><code>{{ $santri->nomor_induk }}</code></td>
                                    <td>
                                        <strong>{{ $santri->nama }}</strong><br>
                                        <small class="text-muted">{{ $santri->nama_orang_tua }} -
                                            {{ $santri->no_hp_orang_tua }}</small>
                                    </td>
                                    <td>{{ $santri->kelas_kamar }}</td>
                                    <td class="fw-bold text-danger">Rp {{ number_format($hutang, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($santri->batas_hutang, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge {{ $badgeClass }}">{{ number_format($percentage, 1) }}%</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('santri.show', $santri) }}" class="btn btn-sm btn-info"
                                            title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('transactions.payment.form', ['santri_id' => $santri->id]) }}"
                                            class="btn btn-sm btn-success" title="Bayar">
                                            <i class="bi bi-cash-coin"></i> Bayar
                                        </a>
                                        <form action="{{ route('whatsapp.send_debt', $santri) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success"
                                                title="Kirim WA Ringkasan Hutang" {{ !$santri->no_hp_orang_tua ? 'disabled' : '' }}>
                                                <i class="bi bi-whatsapp"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-success">
                                        <i class="bi bi-check-circle"></i> Tidak ada santri yang berhutang
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(isset($santri_hutang))
                    <div class="mt-3">
                        {{ $santri_hutang->links() }}
                    </div>
                @endif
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