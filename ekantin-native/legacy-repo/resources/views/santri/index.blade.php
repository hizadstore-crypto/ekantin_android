<x-app-layout>
    <style>
        * {
            box-sizing: border-box;
        }

        .search-box {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            max-width: 100%;
        }

        .santri-card {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }

        .santri-card:active {
            transform: scale(0.98);
        }

        .santri-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: #212529;
            margin-bottom: 2px;
        }

        .santri-info {
            font-size: 0.75rem;
            color: #6c757d;
            margin-bottom: 6px;
        }

        .santri-saldo {
            font-weight: 700;
            font-size: 0.85rem;
        }

        .badge-mini {
            font-size: 0.65rem;
            padding: 3px 8px;
            border-radius: 8px;
            font-weight: 600;
        }

        .fab-button {
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #ffc107;
            color: #212529;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            font-size: 1.5rem;
            z-index: 1000;
            text-decoration: none;
        }

        .fab-button:hover {
            background: #ffca28;
            color: #212529;
        }

        .filter-chips {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            overflow-y: hidden;
            padding-bottom: 8px;
            margin-top: 12px;
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        .filter-chips::-webkit-scrollbar {
            height: 2px;
        }

        .chip {
            padding: 6px 12px;
            border-radius: 16px;
            border: 1px solid #dee2e6;
            background: white;
            font-size: 0.75rem;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.2s;
        }

        .chip.active {
            background: #ffc107;
            border-color: #ffc107;
            color: #212529;
            font-weight: 600;
        }
    </style>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">
        <!-- Search Box -->
        <div class="search-box">
            <input type="text" id="searchInput" class="form-control" placeholder="🔍 Cari nomor induk atau nama..." value="{{ request('search') }}" style="border: none; background: #f8f9fa; border-radius: 8px; font-size: 0.85rem;">

            <div class="filter-chips">
                <div class="chip {{ !request('status') && !request('hutang') ? 'active' : '' }}" data-filter="semua">Semua</div>
                <div class="chip {{ request('status') == '1' ? 'active' : '' }}" data-filter="aktif">Aktif</div>
                <div class="chip {{ request('status') == '0' ? 'active' : '' }}" data-filter="tidak-aktif">Tidak Aktif</div>
                <div class="chip {{ request('hutang') == 'diizinkan' ? 'active' : '' }}" data-filter="diizinkan">Diizinkan Hutang</div>
                <div class="chip {{ request('hutang') == 'belum_diizinkan' ? 'active' : '' }}" data-filter="belum-diizinkan">Belum Diizinkan</div>
            </div>
        </div>

        @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
        <div class="d-flex gap-2 mb-3">
            <button type="button" class="btn btn-sm" style="background: #198754; color: white; border-radius: 8px; flex: 1;" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="bi bi-file-earmark-excel"></i> Import Excel
            </button>
            <a href="{{ route('santri.create') }}" class="btn btn-sm" style="background: #0d6efd; color: white; border-radius: 8px; flex: 1;">
                <i class="bi bi-plus-circle"></i> Tambah Santri
            </a>
        </div>
        @endif

        <!-- Santri List -->
        <div id="santriList">
            @forelse($santri as $s)
            <div class="santri-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="flex-grow-1">
                        <div class="santri-name">{{ $s->nama }}</div>
                        <div class="santri-info">
                            <i class="bi bi-card-text"></i> {{ $s->nomor_induk }} •
                            <i class="bi bi-house-door"></i> {{ $s->kelas_kamar }}
                        </div>
                    </div>
                    <span class="badge-mini {{ $s->is_active ? 'bg-success' : 'bg-secondary' }}">
                        {{ $s->is_active ? 'Aktif' : 'Non-Aktif' }}
                    </span>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="santri-saldo {{ $s->saldo >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $s->saldo >= 0 ? 'Rp' : '-Rp' }} {{ number_format(abs($s->saldo), 0, ',', '.') }}
                        </div>
                        <span class="badge-mini {{ $s->status_hutang == 'diizinkan' ? 'bg-success' : ($s->status_hutang == 'diblokir' ? 'bg-danger' : 'bg-warning text-dark') }}">
                            {{ $s->status_hutang == 'diizinkan' ? 'Diizinkan' : ($s->status_hutang == 'diblokir' ? 'Diblokir' : 'Belum Diizinkan') }}
                        </span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('santri.show', $s) }}" class="btn btn-sm btn-info" style="border-radius: 8px;">
                            <i class="bi bi-eye"></i>
                        </a>
                        @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
                        <a href="{{ route('santri.edit', $s) }}" class="btn btn-sm btn-warning" style="border-radius: 8px;">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if(Auth::user()->role == 'admin')
                        <form action="{{ route('santri.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus santri {{ $s->nama }}? Data transaksi yang terkait juga akan terhapus.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" style="border-radius: 8px;">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        @endif
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="text-center py-5" style="color: #999;">
                <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                <p class="mt-3 mb-0">Tidak ada data santri</p>
            </div>
            @endforelse
        </div>

        @if($santri->hasPages())
        <div class="d-flex justify-content-center mt-3">
            {{ $santri->links() }}
        </div>
        @endif
    </div>

    @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
    <!-- FAB Button -->
    <a href="{{ route('santri.create') }}" class="fab-button">
        <i class="bi bi-plus"></i>
    </a>

    <!-- Import Modal -->
    <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('santri.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="importModalLabel">
                            <i class="bi bi-file-earmark-excel text-success"></i> Import Data Santri
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>Petunjuk:</strong>
                            <ol class="mb-0 mt-2">
                                <li>Download template Excel terlebih dahulu</li>
                                <li>Isi data santri sesuai format template</li>
                                <li>Upload file yang sudah diisi</li>
                                <li>Data dengan nomor induk yang sudah ada akan dilewati</li>
                            </ol>
                        </div>

                        <div class="mb-3">
                            <a href="{{ route('santri.template') }}" class="btn btn-outline-success w-100">
                                <i class="bi bi-download"></i> Download Template Excel
                            </a>
                        </div>

                        <div class="mb-3">
                            <label for="importFile" class="form-label">Pilih File Excel <span class="text-danger">*</span></label>
                            <input type="file" class="form-control @error('file') is-invalid @enderror"
                                   id="importFile" name="file" accept=".xlsx,.xls,.csv" required>
                            @error('file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @error('import')
                                <div class="text-danger mt-2">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Format: .xlsx, .xls, .csv | Max: 2MB</small>
                        </div>

                        <div id="fileInfo" class="alert alert-secondary d-none">
                            <strong>File dipilih:</strong> <span id="fileName"></span><br>
                            <strong>Ukuran:</strong> <span id="fileSize"></span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-upload"></i> Import Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    @push('scripts')
    <script>
        // Filter chips functionality
        const chips = document.querySelectorAll('.chip');
        const searchInput = document.getElementById('searchInput');
        let searchTimeout;

        // Handle chip clicks
        chips.forEach(chip => {
            chip.addEventListener('click', function() {
                const filterValue = this.dataset.filter;
                const url = new URL(window.location.href);

                // Clear existing filter params
                url.searchParams.delete('status');
                url.searchParams.delete('hutang');

                // Set new filter based on clicked chip
                if (filterValue === 'aktif') {
                    url.searchParams.set('status', '1');
                } else if (filterValue === 'tidak-aktif') {
                    url.searchParams.set('status', '0');
                } else if (filterValue === 'diizinkan') {
                    url.searchParams.set('hutang', 'diizinkan');
                } else if (filterValue === 'belum-diizinkan') {
                    url.searchParams.set('hutang', 'belum_diizinkan');
                }

                // Maintain search parameter
                const searchValue = searchInput.value.trim();
                if (searchValue) {
                    url.searchParams.set('search', searchValue);
                }

                // Redirect to filtered URL
                window.location.href = url.toString();
            });
        });

        // Handle search input with debounce
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const url = new URL(window.location.href);
                const searchValue = this.value.trim();

                if (searchValue) {
                    url.searchParams.set('search', searchValue);
                } else {
                    url.searchParams.delete('search');
                }

                window.location.href = url.toString();
            }, 500);
        });

        // Show file info when file selected (for import modal)
        @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
        const importFileInput = document.getElementById('importFile');
        if (importFileInput) {
            importFileInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    document.getElementById('fileName').textContent = file.name;
                    document.getElementById('fileSize').textContent = (file.size / 1024).toFixed(2) + ' KB';
                    document.getElementById('fileInfo').classList.remove('d-none');
                } else {
                    document.getElementById('fileInfo').classList.add('d-none');
                }
            });
        }

        // Show modal if there's import error
        @if($errors->has('file') || $errors->has('import'))
            var importModal = new bootstrap.Modal(document.getElementById('importModal'));
            importModal.show();
        @endif
        @endif
    </script>
    @endpush
</x-app-layout>
