<x-app-layout>
    <x-slot name="header">Deposit Saldo</x-slot>

    @push('styles')
        <style>
            .santri-suggestion-item {
                cursor: pointer;
                transition: all 0.2s;
            }

            .santri-suggestion-item:hover {
                background-color: #f8f9fa;
                transform: translateX(5px);
            }

            #santriSuggestions {
                max-height: 300px;
                overflow-y: auto;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            }

            #santriSuggestions::-webkit-scrollbar {
                width: 6px;
            }

            #santriSuggestions::-webkit-scrollbar-thumb {
                background: #888;
                border-radius: 3px;
            }

            .quick-amount-btn:hover {
                transform: scale(1.05);
                transition: all 0.2s;
            }
        </style>
    @endpush

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-wallet2"></i> Form Deposit Saldo Santri</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('transactions.deposit.process') }}" method="POST">
                            @csrf

                            <!-- Search Santri -->
                            <div class="mb-4">
                                <label for="searchSantri" class="form-label fw-bold">Cari Santri <span
                                        class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <input type="text"
                                        class="form-control form-control-lg @error('santri_id') is-invalid @enderror"
                                        id="searchSantri" placeholder="🔍 Ketik nama atau nomor induk santri..."
                                        autocomplete="off" autofocus>
                                    <div id="santriSuggestions"
                                        class="position-absolute w-100 bg-white border rounded shadow-sm mt-1"
                                        style="z-index: 1000; display: none;"></div>
                                </div>
                                @error('santri_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Minimal 2 karakter untuk mencari</small>
                            </div>

                            <input type="hidden" name="santri_id" id="santriId" required>

                            <!-- Selected Santri Info -->
                            <div id="santriInfo" class="alert alert-info border-info" style="display: none;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-2"><i class="bi bi-person-check-fill"></i> Santri Dipilih:</h6>
                                        <p class="mb-1"><strong id="santriName" class="fs-5"></strong></p>
                                        <p class="mb-1"><i class="bi bi-credit-card"></i> No. Induk: <span
                                                id="santriNomor"></span></p>
                                        <p class="mb-1"><i class="bi bi-house-door"></i> Kelas/Kamar: <span
                                                id="santriKelas"></span></p>
                                        <p class="mb-0"><i class="bi bi-wallet"></i> Saldo Saat Ini: <span
                                                id="santriSaldo" class="fw-bold fs-5"></span></p>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearSantri()">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Jumlah Deposit -->
                            <div class="mb-4">
                                <label for="jumlah" class="form-label fw-bold">Jumlah Deposit <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-primary text-white">Rp</span>
                                    <input type="number" class="form-control @error('jumlah') is-invalid @enderror"
                                        id="jumlah" name="jumlah" min="1" placeholder="0" required>
                                </div>
                                @error('jumlah')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Minimal deposit: Rp 1.000</small>
                            </div>

                            <!-- Quick Amount Buttons -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">Nominal Cepat</label>
                                <div class="row g-2">
                                    <div class="col-4 col-md-2">
                                        <button type="button" class="btn btn-outline-primary w-100 quick-amount-btn"
                                            onclick="setAmount(10000)">
                                            <small>10rb</small>
                                        </button>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <button type="button" class="btn btn-outline-primary w-100 quick-amount-btn"
                                            onclick="setAmount(20000)">
                                            <small>20rb</small>
                                        </button>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <button type="button" class="btn btn-outline-primary w-100 quick-amount-btn"
                                            onclick="setAmount(50000)">
                                            <small>50rb</small>
                                        </button>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <button type="button" class="btn btn-outline-primary w-100 quick-amount-btn"
                                            onclick="setAmount(100000)">
                                            <small>100rb</small>
                                        </button>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <button type="button" class="btn btn-outline-primary w-100 quick-amount-btn"
                                            onclick="setAmount(200000)">
                                            <small>200rb</small>
                                        </button>
                                    </div>
                                    <div class="col-4 col-md-2">
                                        <button type="button" class="btn btn-outline-primary w-100 quick-amount-btn"
                                            onclick="setAmount(500000)">
                                            <small>500rb</small>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Manual Date Toggle -->
                            <div class="mb-4">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <label class="form-label fw-bold mb-0">Tanggal Transaksi</label>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="toggleManualDate"
                                            onchange="toggleDateInput()">
                                        <label class="form-check-label" for="toggleManualDate">
                                            <small>Input Manual</small>
                                        </label>
                                    </div>
                                </div>
                                <div id="manualDateContainer" style="display: none;">
                                    <input type="date" class="form-control" name="transaction_date" id="transactionDate"
                                        max="{{ date('Y-m-d') }}">
                                    <small class="text-muted">Tanggal tidak boleh lebih dari hari ini</small>
                                </div>
                                <div id="autoDateInfo">
                                    <div class="alert alert-light border mb-0">
                                        <i class="bi bi-calendar-check"></i> <strong>{{ date('d/m/Y') }}</strong> (Hari
                                        ini)
                                    </div>
                                </div>
                            </div>

                            <!-- Keterangan -->
                            <div class="mb-4">
                                <label for="keterangan" class="form-label fw-bold">Keterangan (Opsional)</label>
                                <textarea class="form-control" id="keterangan" name="keterangan" rows="3"
                                    placeholder="Catatan tambahan untuk transaksi ini..."></textarea>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-between gap-2">
                                <a href="{{ route('dashboard') }}" class="btn btn-secondary btn-lg">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit" disabled>
                                    <i class="bi bi-check-circle-fill"></i> Proses Deposit
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            let selectedSantri = null;
            let searchTimeout;

            // Search with debounce
            document.getElementById('searchSantri').addEventListener('input', function (e) {
                let query = e.target.value;
                console.log('Search query:', query);

                clearTimeout(searchTimeout);

                if (query.length >= 2) {
                    // Show loading
                    document.getElementById('santriSuggestions').innerHTML =
                        '<div class="p-3 text-center"><div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div> <span class="ms-2 text-muted">Mencari santri...</span></div>';
                    document.getElementById('santriSuggestions').style.display = 'block';

                    searchTimeout = setTimeout(() => {
                        console.log('Fetching santri with query:', query);
                        fetch(`/api/santri/search?q=${query}`)
                            .then(res => {
                                console.log('Response status:', res.status);
                                return res.json();
                            })
                            .then(data => {
                                console.log('Search results:', data);
                                showSuggestions(data);
                            })
                            .catch(err => {
                                console.error('Error searching santri:', err);
                                document.getElementById('santriSuggestions').innerHTML =
                                    '<div class="p-3 text-danger text-center"><i class="bi bi-exclamation-triangle"></i> Gagal mencari santri</div>';
                                document.getElementById('santriSuggestions').style.display = 'block';
                            });
                    }, 300);
                } else if (query.length > 0) {
                    document.getElementById('santriSuggestions').innerHTML =
                        '<div class="p-3 text-muted text-center"><i class="bi bi-info-circle"></i> Ketik minimal 2 karakter</div>';
                    document.getElementById('santriSuggestions').style.display = 'block';
                } else {
                    document.getElementById('santriSuggestions').style.display = 'none';
                }
            });

            // Close suggestions when clicking outside
            document.addEventListener('click', function (e) {
                if (!e.target.closest('#searchSantri') && !e.target.closest('#santriSuggestions')) {
                    document.getElementById('santriSuggestions').style.display = 'none';
                }
            });

            function showSuggestions(santris) {
                if (santris.length === 0) {
                    document.getElementById('santriSuggestions').innerHTML =
                        '<div class="p-3 text-muted text-center"><i class="bi bi-search"></i> Tidak ada santri ditemukan</div>';
                    document.getElementById('santriSuggestions').style.display = 'block';
                    return;
                }

                let html = '';
                santris.forEach(santri => {
                    let saldoClass = santri.saldo >= 0 ? 'text-success' : 'text-danger';
                    let statusBadge = '';
                    if (santri.status_hutang === 'diblokir') {
                        statusBadge = '<span class="badge bg-danger ms-2">Diblokir</span>';
                    }

                    html += `
                        <div class="santri-suggestion-item p-3 border-bottom" onclick='selectSantri(${JSON.stringify(santri)})'>
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <strong class="d-block">${santri.nama}</strong>
                                    ${statusBadge}
                                    <small class="text-muted d-block">
                                        <i class="bi bi-credit-card"></i> ${santri.nomor_induk} |
                                        <i class="bi bi-house-door"></i> ${santri.kelas_kamar}
                                    </small>
                                </div>
                                <div class="text-end">
                                    <span class="${saldoClass} fw-bold">
                                        Rp ${formatNumber(santri.saldo)}
                                    </span>
                                </div>
                            </div>
                        </div>
                    `;
                });

                document.getElementById('santriSuggestions').innerHTML = html;
                document.getElementById('santriSuggestions').style.display = 'block';
            }

            function selectSantri(santri) {
                selectedSantri = santri;
                document.getElementById('santriId').value = santri.id;
                document.getElementById('searchSantri').value = santri.nama;
                document.getElementById('santriName').textContent = santri.nama;
                document.getElementById('santriNomor').textContent = santri.nomor_induk;
                document.getElementById('santriKelas').textContent = santri.kelas_kamar;
                document.getElementById('santriSaldo').textContent = `Rp ${formatNumber(santri.saldo)}`;
                document.getElementById('santriSaldo').className = santri.saldo >= 0 ? 'fw-bold fs-5 text-success' : 'fw-bold fs-5 text-danger';
                document.getElementById('santriInfo').style.display = 'block';
                document.getElementById('santriSuggestions').style.display = 'none';
                checkFormValid();

                // Focus on amount input
                document.getElementById('jumlah').focus();
            }

            function clearSantri() {
                selectedSantri = null;
                document.getElementById('santriId').value = '';
                document.getElementById('searchSantri').value = '';
                document.getElementById('santriInfo').style.display = 'none';
                checkFormValid();
                document.getElementById('searchSantri').focus();
            }

            function setAmount(amount) {
                document.getElementById('jumlah').value = amount;
                checkFormValid();
            }

            function checkFormValid() {
                let valid = document.getElementById('santriId').value &&
                    document.getElementById('jumlah').value >= 1000;
                document.getElementById('btnSubmit').disabled = !valid;
            }

            function formatNumber(num) {
                return new Intl.NumberFormat('id-ID').format(num);
            }

            function toggleDateInput() {
                const toggle = document.getElementById('toggleManualDate');
                const manualContainer = document.getElementById('manualDateContainer');
                const autoInfo = document.getElementById('autoDateInfo');
                const dateInput = document.getElementById('transactionDate');

                if (toggle.checked) {
                    manualContainer.style.display = 'block';
                    autoInfo.style.display = 'none';

                    // Restore saved date or set to today
                    const savedDate = localStorage.getItem('savedTransactionDate');
                    dateInput.value = savedDate || '{{ date("Y-m-d") }}';
                    dateInput.required = true;

                    // Save toggle state
                    localStorage.setItem('manualDateEnabled', 'true');
                } else {
                    manualContainer.style.display = 'none';
                    autoInfo.style.display = 'block';
                    dateInput.value = '';
                    dateInput.required = false;

                    // Clear saved data when switching to automatic
                    localStorage.removeItem('manualDateEnabled');
                    localStorage.removeItem('savedTransactionDate');
                }
            }

            // Restore manual date state on page load
            document.addEventListener('DOMContentLoaded', function () {
                const manualDateEnabled = localStorage.getItem('manualDateEnabled') === 'true';
                const toggle = document.getElementById('toggleManualDate');

                if (manualDateEnabled) {
                    toggle.checked = true;
                    toggleDateInput();
                }

                // Save date to localStorage when user selects a date
                const dateInput = document.getElementById('transactionDate');
                dateInput.addEventListener('change', function () {
                    if (toggle.checked && dateInput.value) {
                        localStorage.setItem('savedTransactionDate', dateInput.value);
                    }
                });
            });

            document.getElementById('jumlah').addEventListener('input', checkFormValid);
        </script>
    @endpush
</x-app-layout>