<x-app-layout>
    <x-slot name="header">Laporan Produk Terlaris</x-slot>

    <div class="container-fluid">
        <!-- Period Filter -->
        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('reports.top-products') }}" method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Periode</label>
                        <select name="period" class="form-select">
                            <option value="today" {{ request('period', 'today') == 'today' ? 'selected' : '' }}>Hari Ini</option>
                            <option value="week" {{ request('period') == 'week' ? 'selected' : '' }}>Minggu Ini</option>
                            <option value="month" {{ request('period') == 'month' ? 'selected' : '' }}>Bulan Ini</option>
                            <option value="year" {{ request('period') == 'year' ? 'selected' : '' }}>Tahun Ini</option>
                            <option value="all" {{ request('period') == 'all' ? 'selected' : '' }}>Semua Waktu</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-select">
                            <option value="">Semua Kategori</option>
                            <option value="makanan" {{ request('kategori') == 'makanan' ? 'selected' : '' }}>Makanan</option>
                            <option value="minuman" {{ request('kategori') == 'minuman' ? 'selected' : '' }}>Minuman</option>
                            <option value="snack" {{ request('kategori') == 'snack' ? 'selected' : '' }}>Snack</option>
                            <option value="lainnya" {{ request('kategori') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Limit</label>
                        <select name="limit" class="form-select">
                            <option value="10" {{ request('limit', '10') == '10' ? 'selected' : '' }}>Top 10</option>
                            <option value="20" {{ request('limit') == '20' ? 'selected' : '' }}>Top 20</option>
                            <option value="50" {{ request('limit') == '50' ? 'selected' : '' }}>Top 50</option>
                            <option value="100" {{ request('limit') == '100' ? 'selected' : '' }}>Top 100</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>
                            <a href="{{ route('reports.top-products.pdf', ['period' => request('period', 'today'), 'kategori' => request('kategori'), 'limit' => request('limit', 10)]) }}" class="btn btn-success" target="_blank">
                                <i class="bi bi-file-pdf"></i> Cetak PDF
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6>Total Produk Terjual</h6>
                        <h3>{{ $summary['total_products_sold'] ?? 0 }}</h3>
                        <small>Unit</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6>Total Penjualan</h6>
                        <h3>Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6>Jumlah Transaksi</h6>
                        <h3>{{ $summary['total_transactions'] ?? 0 }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6>Produk Berbeda</h6>
                        <h3>{{ $summary['unique_products'] ?? 0 }}</h3>
                        <small>Jenis</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Products Table -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5>Daftar Produk Terlaris</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th width="50">Rank</th>
                                <th>Kode</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Qty Terjual</th>
                                <th>Total Penjualan</th>
                                <th>% Kontribusi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($top_products ?? [] as $index => $product)
                            @php
                                $percentage = $summary['total_revenue'] > 0 ? ($product->total_revenue / $summary['total_revenue'] * 100) : 0;
                            @endphp
                            <tr>
                                <td>
                                    @if($index == 0)
                                        <span class="badge bg-warning text-dark fs-5">🥇</span>
                                    @elseif($index == 1)
                                        <span class="badge bg-secondary fs-5">🥈</span>
                                    @elseif($index == 2)
                                        <span class="badge bg-danger fs-5">🥉</span>
                                    @else
                                        <span class="badge bg-light text-dark">{{ $index + 1 }}</span>
                                    @endif
                                </td>
                                <td><code>{{ $product->kode_produk }}</code></td>
                                <td>
                                    <strong>{{ $product->nama_produk }}</strong>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ ucfirst($product->kategori) }}</span>
                                </td>
                                <td class="fw-bold">Rp {{ number_format($product->harga, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge bg-info text-dark fs-6">{{ number_format($product->total_quantity) }} unit</span>
                                </td>
                                <td class="fw-bold text-success">
                                    Rp {{ number_format($product->total_revenue, 0, ',', '.') }}
                                </td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-success" role="progressbar" 
                                             style="width: {{ $percentage }}%" 
                                             aria-valuenow="{{ $percentage }}" 
                                             aria-valuemin="0" aria-valuemax="100">
                                            {{ number_format($percentage, 1) }}%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-1"></i><br>
                                    Tidak ada data penjualan untuk periode ini
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Category Breakdown -->
        @if(isset($category_breakdown) && count($category_breakdown) > 0)
        <div class="row g-3 mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5>Breakdown Per Kategori</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($category_breakdown as $category => $data)
                            <div class="col-md-3 mb-3">
                                <div class="card border-secondary">
                                    <div class="card-body">
                                        <h6 class="text-uppercase text-muted">{{ $category }}</h6>
                                        <p class="mb-1"><strong>Qty:</strong> {{ number_format($data['quantity']) }} unit</p>
                                        <p class="mb-0"><strong>Revenue:</strong> Rp {{ number_format($data['revenue'], 0, ',', '.') }}</p>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    @push('styles')
    <style>
        @media print {
            .btn, .card-header, nav, .no-print, form { display: none !important; }
            .card { border: none !important; box-shadow: none !important; }
        }
    </style>
    @endpush
</x-app-layout>
