<x-app-layout>
    <x-slot name="header">Data Produk</x-slot>

    <div class="container-fluid">
        <!-- Search & Filter -->
        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('products.index') }}" method="GET" id="searchForm" class="row g-2 g-md-3">
                    <div class="col-12 col-md-4">
                        <input type="text" name="search" id="searchInput" class="form-control" placeholder="Cari produk..." value="{{ request('search') }}">
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="kategori" id="kategoriFilter" class="form-select">
                            <option value="">Semua Kategori</option>
                            <option value="makanan" {{ request('kategori') == 'makanan' ? 'selected' : '' }}>Makanan</option>
                            <option value="minuman" {{ request('kategori') == 'minuman' ? 'selected' : '' }}>Minuman</option>
                            <option value="snack" {{ request('kategori') == 'snack' ? 'selected' : '' }}>Snack</option>
                            <option value="lainnya" {{ request('kategori') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="status" id="statusFilter" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="tersedia" {{ request('status') == 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                            <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>Habis</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill">
                                <i class="bi bi-search"></i> <span class="d-none d-md-inline">Cari</span>
                            </button>
                            <a href="{{ route('products.index') }}" class="btn btn-secondary">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                            @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
                            <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#importModal">
                                <i class="bi bi-file-earmark-excel"></i>
                            </button>
                            <a href="{{ route('products.create') }}" class="btn btn-success">
                                <i class="bi bi-plus-circle"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive" id="tableContainer">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                            <tr>
                                <td><code>{{ $product->kode_produk }}</code></td>
                                <td>
                                    <strong>{{ $product->nama_produk }}</strong>
                                    @if($product->deskripsi)
                                    <br><small class="text-muted">{{ Str::limit($product->deskripsi, 50) }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ ucfirst($product->kategori) }}</span>
                                </td>
                                <td class="fw-bold">Rp {{ number_format($product->harga, 0, ',', '.') }}</td>
                                <td>
                                    @if($product->stok > 10)
                                        <span class="badge bg-success">{{ $product->stok }}</span>
                                    @elseif($product->stok > 0)
                                        <span class="badge bg-warning">{{ $product->stok }}</span>
                                    @else
                                        <span class="badge bg-danger">{{ $product->stok }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($product->status === 'tersedia')
                                        <span class="badge bg-success">Tersedia</span>
                                    @else
                                        <span class="badge bg-danger">Habis</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-info" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
                                    <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('products.destroy', $product) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus produk {{ $product->nama_produk }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Tidak ada data produk</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3" id="paginationContainer">
                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const kategoriFilter = document.getElementById('kategoriFilter');
        const statusFilter = document.getElementById('statusFilter');
        const tableContainer = document.getElementById('tableContainer');
        const paginationContainer = document.getElementById('paginationContainer');

        function performSearch() {
            const searchValue = searchInput.value;
            const kategoriValue = kategoriFilter.value;
            const statusValue = statusFilter.value;
            const url = new URL(window.location.href);

            if (searchValue) {
                url.searchParams.set('search', searchValue);
            } else {
                url.searchParams.delete('search');
            }

            if (kategoriValue) {
                url.searchParams.set('kategori', kategoriValue);
            } else {
                url.searchParams.delete('kategori');
            }

            if (statusValue) {
                url.searchParams.set('status', statusValue);
            } else {
                url.searchParams.delete('status');
            }

            url.searchParams.delete('page');

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                const newTable = doc.querySelector('#tableContainer');
                const newPagination = doc.querySelector('#paginationContainer');

                if (newTable) {
                    tableContainer.innerHTML = newTable.innerHTML;
                }

                if (newPagination) {
                    paginationContainer.innerHTML = newPagination.innerHTML;
                }

                window.history.pushState({}, '', url);
            })
            .catch(error => console.error('Error:', error));
        }

        // Live search on input
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(performSearch, 300);
        });

        // Search on filter change
        kategoriFilter.addEventListener('change', performSearch);
        statusFilter.addEventListener('change', performSearch);

        // Handle pagination clicks
        document.addEventListener('click', function(e) {
            if (e.target.closest('.pagination a')) {
                e.preventDefault();
                const url = e.target.closest('.pagination a').href;

                fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');

                    const newTable = doc.querySelector('#tableContainer');
                    const newPagination = doc.querySelector('#paginationContainer');

                    if (newTable) {
                        tableContainer.innerHTML = newTable.innerHTML;
                    }

                    if (newPagination) {
                        paginationContainer.innerHTML = newPagination.innerHTML;
                    }

                    window.history.pushState({}, '', url);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                })
                .catch(error => console.error('Error:', error));
            }
        });
    </script>
    @endpush

    <!-- Import Modal -->
    <div class="modal fade" id="importModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Import Data Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('products.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>Petunjuk:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Download template Excel terlebih dahulu</li>
                                <li>Isi data produk sesuai format</li>
                                <li>Upload file yang sudah diisi</li>
                                <li>Format: .xlsx, .xls, atau .csv (max 2MB)</li>
                            </ul>
                        </div>

                        <div class="mb-3">
                            <a href="{{ route('products.template') }}" class="btn btn-success w-100">
                                <i class="bi bi-download"></i> Download Template Excel
                            </a>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Pilih File Excel</label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            <div class="form-text">Format: .xlsx, .xls, atau .csv (maksimal 2MB)</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload"></i> Import Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
