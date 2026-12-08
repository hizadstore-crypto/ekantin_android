<x-app-layout>
    <x-slot name="header">Tarik Saldo</x-slot>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5>Form Penarikan Saldo Santri</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('transactions.withdrawal.process') }}" method="POST">
                            @csrf

                            <!-- Search Santri -->
                            <div class="mb-3">
                                <label for="searchSantri" class="form-label">Cari Santri <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('santri_id') is-invalid @enderror"
                                    id="searchSantri" placeholder="Ketik nama atau nomor induk santri..." autofocus>
                                <div id="santriSuggestions" class="list-group position-absolute"
                                    style="z-index: 1000; display: none;"></div>
                                @error('santri_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <input type="hidden" name="santri_id" id="santriId" required>

                            <!-- Selected Santri Info -->
                            <div id="santriInfo" class="alert alert-info" style="display: none;">
                                <h6>Santri Dipilih:</h6>
                                <p class="mb-1"><strong id="santriName"></strong></p>
                                <p class="mb-1">No. Induk: <span id="santriNomor"></span></p>
                                <p class="mb-0">Saldo Saat Ini: <span id="santriSaldo"
                                        class="fw-bold text-success"></span></p>
                            </div>

                            <!-- Jumlah Penarikan -->
                            <div class="mb-3">
                                <label for="jumlah" class="form-label">Jumlah Penarikan <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('jumlah') is-invalid @enderror"
                                        id="jumlah" name="jumlah" min="1" required>
                                </div>
                                @error('jumlah')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Minimal tarik: Rp 1.000</small>
                            </div>

                            <!-- Quick Amount Buttons -->
                            <div class="mb-3">
                                <label class="form-label">Nominal Cepat</label>
                                <div class="btn-group d-flex flex-wrap" role="group">
                                    <button type="button" class="btn btn-outline-secondary"
                                        onclick="setAmount(10000)">10rb</button>
                                    <button type="button" class="btn btn-outline-secondary"
                                        onclick="setAmount(20000)">20rb</button>
                                    <button type="button" class="btn btn-outline-secondary"
                                        onclick="setAmount(50000)">50rb</button>
                                    <button type="button" class="btn btn-outline-secondary"
                                        onclick="setAmount(100000)">100rb</button>
                                    <button type="button" class="btn btn-outline-secondary" id="btnWithdrawAll"
                                        style="display: none;">Tarik Semua</button>
                                </div>
                            </div>

                            <!-- Manual Date Toggle -->
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <label class="form-label mb-0">Tanggal Transaksi</label>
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
                            <div class="mb-3">
                                <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                                <textarea class="form-control" id="keterangan" name="keterangan" rows="3"
                                    placeholder="Alasan penarikan..."></textarea>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-flex justify-content-between">
                                <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-warning" id="btnSubmit" disabled>
                                    <i class="bi bi-cash-stack"></i> Proses Penarikan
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

            document.getElementById('searchSantri').addEventListener('input', function (e) {
                let query = e.target.value;
                if (query.length >= 2) {
                    fetch(`/api/santri/search?q=${query}&has_balance=1`)
                        .then(res => res.json())
                        .then(data => {
                            showSuggestions(data);
                        });
                } else {
                    document.getElementById('santriSuggestions').style.display = 'none';
                }
            });

            function showSuggestions(santris) {
                let html = '';
                santris.forEach(santri => {
                    if (santri.saldo > 0) {
                        html += `
                            <button type="button" class="list-group-item list-group-item-action" onclick='selectSantri(${JSON.stringify(santri)})'>
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong>${santri.nama}</strong><br>
                                        <small>No. Induk: ${santri.nomor_induk} | ${santri.kelas_kamar}</small>
                                    </div>
                                    <div class="text-end">
                                        <span class="text-success fw-bold">
                                            Rp ${formatNumber(santri.saldo)}
                                        </span>
                                    </div>
                                </div>
                            </button>
                        `;
                    }
                });

                if (!html) {
                    html = '<div class="list-group-item text-muted">Tidak ada santri dengan saldo</div>';
                }

                document.getElementById('santriSuggestions').innerHTML = html;
                document.getElementById('santriSuggestions').style.display = 'block';
            }

            function selectSantri(santri) {
                selectedSantri = santri;

                document.getElementById('santriId').value = santri.id;
                document.getElementById('searchSantri').value = santri.nama;
                document.getElementById('santriName').textContent = santri.nama;
                document.getElementById('santriNomor').textContent = santri.nomor_induk;
                document.getElementById('santriSaldo').textContent = `Rp ${formatNumber(santri.saldo)}`;
                document.getElementById('santriInfo').style.display = 'block';
                document.getElementById('santriSuggestions').style.display = 'none';

                // Show withdraw all button
                let btnWithdrawAll = document.getElementById('btnWithdrawAll');
                btnWithdrawAll.style.display = 'block';
                btnWithdrawAll.onclick = function () { setAmount(santri.saldo); };
                btnWithdrawAll.textContent = `Tarik Semua (Rp ${formatNumber(santri.saldo)})`;

                checkFormValid();
            }

            function setAmount(amount) {
                document.getElementById('jumlah').value = amount;
                checkFormValid();
            }

            function checkFormValid() {
                let jumlah = parseInt(document.getElementById('jumlah').value) || 0;
                let valid = document.getElementById('santriId').value &&
                    jumlah >= 1000 &&
                    selectedSantri &&
                    jumlah <= selectedSantri.saldo;

                document.getElementById('btnSubmit').disabled = !valid;

                if (selectedSantri && jumlah > selectedSantri.saldo) {
                    document.getElementById('jumlah').classList.add('is-invalid');
                } else {
                    document.getElementById('jumlah').classList.remove('is-invalid');
                }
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