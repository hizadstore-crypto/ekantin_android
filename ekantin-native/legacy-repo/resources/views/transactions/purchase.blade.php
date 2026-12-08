<x-app-layout>
    <x-slot name="header">Pembelian (POS)</x-slot>

    @push('styles')
        <style>
            .hover-shadow:hover {
                box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15) !important;
                transform: translateY(-2px);
            }

            .hover-bg-light:hover {
                background-color: #f8f9fa;
            }

            #santriSuggestions::-webkit-scrollbar {
                width: 6px;
            }

            #santriSuggestions::-webkit-scrollbar-thumb {
                background: #888;
                border-radius: 3px;
            }
        </style>
    @endpush

    <div class="container-fluid">
        <form id="purchaseForm" action="{{ route('transactions.purchase.process') }}" method="POST">
            @csrf
            <div class="row g-3">
                <!-- Left Panel - Product Selection -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Pilih Produk</h5>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="showManualEntry()">
                                <i class="bi bi-plus-circle"></i> Tambah Manual
                            </button>
                        </div>
                        <div class="card-body">
                            <!-- Search Product -->
                            <div class="row g-2 mb-3">
                                <div class="col-md-8">
                                    <input type="text" id="searchProduct" class="form-control form-control-lg"
                                        placeholder="🔍 Cari produk..." autofocus>
                                </div>
                                <div class="col-md-4">
                                    <select id="filterKategori" class="form-select form-select-lg">
                                        <option value="">Semua Kategori</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Manual Entry Form (Hidden) -->
                            <div id="manualEntryForm" class="card border-primary mb-3" style="display: none;">
                                <div class="card-body bg-light">
                                    <h6 class="mb-3"><i class="bi bi-pencil-square"></i> Input Produk Manual</h6>
                                    <div class="row g-2">
                                        <div class="col-md-5">
                                            <label class="form-label">Nama Produk</label>
                                            <input type="text" id="manualNama" class="form-control"
                                                placeholder="Nama produk">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Harga</label>
                                            <input type="number" id="manualHarga" class="form-control" placeholder="0"
                                                min="1">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Jumlah</label>
                                            <input type="number" id="manualQuantity" class="form-control"
                                                placeholder="1" min="1" value="1">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">&nbsp;</label>
                                            <button type="button" class="btn btn-success w-100"
                                                onclick="addManualItem()">
                                                <i class="bi bi-check-lg"></i> Tambah
                                            </button>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-link text-secondary mt-2"
                                        onclick="hideManualEntry()">
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <!-- Product List -->
                            <div id="productList" class="row g-2" style="max-height: 450px; overflow-y: auto;">
                                <div class="col-12 text-center py-4">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Memuat produk...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Panel - Cart & Summary -->
                <div class="col-md-4">
                    <!-- Santri Selection -->
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="bi bi-person-circle"></i> Santri</h6>
                        </div>
                        <div class="card-body">
                            <input type="hidden" name="santri_id" id="santriId" required>
                            <div class="position-relative">
                                <input type="text" id="searchSantri" class="form-control"
                                    placeholder="🔍 Ketik nama/nomor induk..." autocomplete="off">
                                <div id="santriSuggestions"
                                    class="position-absolute w-100 bg-white border rounded shadow-sm mt-1"
                                    style="display: none; max-height: 200px; overflow-y: auto; z-index: 1000;">
                                </div>
                            </div>
                            <div id="santriInfo" class="mt-3 p-2 bg-light rounded" style="display: none;">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <strong id="santriName" class="d-block"></strong>
                                        <small class="text-muted">No. Induk: <span id="santriNomor"></span></small>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearSantri()">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Saldo:</span>
                                    <strong id="santriSaldo"></strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cart -->
                    <div class="card mb-3 border-success">
                        <div
                            class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><i class="bi bi-cart3"></i> Keranjang (<span id="cartCount">0</span>)</h6>
                            <button type="button" class="btn btn-sm btn-outline-light" onclick="clearCart()">
                                <i class="bi bi-trash"></i> Kosongkan
                            </button>
                        </div>
                        <div class="card-body p-2">
                            <div id="cartItems" style="max-height: 250px; overflow-y: auto;">
                                <p class="text-muted text-center py-3">Keranjang masih kosong</p>
                            </div>
                        </div>
                    </div>

                    <!-- Total & Payment -->
                    <div class="card border-primary">
                        <div class="card-body">
                            <div class="mb-3 p-3 bg-light rounded">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Total:</h5>
                                    <h3 class="mb-0 text-primary" id="totalAmount">Rp 0</h3>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Metode Pembayaran <span
                                        class="text-danger">*</span></label>
                                <select name="payment_method" id="paymentMethod" class="form-select form-select-lg"
                                    required>
                                    <option value="">-- Pilih Metode --</option>
                                    <option value="cash">💵 Cash</option>
                                    <option value="deposit">💳 Deposit</option>
                                    <option value="hutang">📝 Hutang</option>
                                </select>
                                <small class="text-muted">Pastikan metode pembayaran sesuai dengan saldo santri</small>
                            </div>

                            <!-- Manual Date Toggle -->
                            <div class="mb-3">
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

                            <div class="mb-3">
                                <label class="form-label">Keterangan (Opsional)</label>
                                <textarea name="keterangan" class="form-control" rows="2"
                                    placeholder="Catatan tambahan..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100" id="btnSubmit" disabled>
                                <i class="bi bi-check-circle-fill"></i> Proses Pembelian
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            let cart = [];
            let totalAmount = 0;
            let allProducts = [];
            let searchTimeout;

            // Load all products on page load
            document.addEventListener('DOMContentLoaded', function () {
                loadProducts();
                loadCategories();
            });

            // Load categories
            function loadCategories() {
                fetch(`{{ route('products.search') }}?q=`)
                    .then(res => res.json())
                    .then(data => {
                        let categories = [...new Set(data.map(p => p.kategori).filter(k => k))];
                        let select = document.getElementById('filterKategori');
                        categories.forEach(cat => {
                            let option = document.createElement('option');
                            option.value = cat;
                            option.textContent = cat;
                            select.appendChild(option);
                        });
                    });
            }

            // Load products
            function loadProducts(search = '', kategori = '') {
                fetch(`{{ route('products.search') }}?q=${search}`)
                    .then(res => res.json())
                    .then(data => {
                        allProducts = data;
                        // Filter by category if selected
                        if (kategori) {
                            data = data.filter(p => p.kategori === kategori);
                        }
                        displayProducts(data);
                    })
                    .catch(err => {
                        console.error('Error loading products:', err);
                        document.getElementById('productList').innerHTML =
                            '<div class="col-12"><p class="text-danger text-center">Gagal memuat produk</p></div>';
                    });
            }

            // Display products
            function displayProducts(products) {
                let html = '';
                if (products.length === 0) {
                    html = '<div class="col-12"><p class="text-muted text-center py-4">Tidak ada produk ditemukan</p></div>';
                } else {
                    products.forEach(product => {
                        let stockBadge = '';
                        if (product.stok > 0) {
                            stockBadge = product.stok < 10 ?
                                `<span class="badge bg-warning text-dark">Stok: ${product.stok}</span>` :
                                `<span class="badge bg-success">Stok: ${product.stok}</span>`;
                        }

                        html += `
                            <div class="col-lg-3 col-md-4 col-6">
                                <div class="card h-100 shadow-sm hover-shadow" style="cursor: pointer; transition: all 0.2s;"
                                     onclick='showQuantityModal(${JSON.stringify(product)})'>
                                    <div class="card-body p-3">
                                        <div class="mb-2">
                                            <h6 class="mb-1" style="font-size: 0.9rem; line-height: 1.3; min-height: 2.6em; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;" title="${product.nama_produk}">
                                                ${product.nama_produk}
                                            </h6>
                                            ${stockBadge}
                                        </div>
                                        <p class="mb-1 small text-muted">${product.kode_produk}</p>
                                        <h5 class="mb-0 text-primary fw-bold">Rp ${formatNumber(product.harga)}</h5>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                }
                document.getElementById('productList').innerHTML = html;
            }

            // Show quantity modal for product
            function showQuantityModal(product) {
                let qty = prompt(`Masukkan jumlah untuk "${product.nama_produk}":`, '1');
                if (qty && parseInt(qty) > 0) {
                    addToCart(product, parseInt(qty));
                }
            }

            // Search Product with debounce
            document.getElementById('searchProduct').addEventListener('input', function (e) {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    let query = e.target.value;
                    let kategori = document.getElementById('filterKategori').value;
                    loadProducts(query, kategori);
                }, 300);
            });

            // Filter by category
            document.getElementById('filterKategori').addEventListener('change', function (e) {
                let query = document.getElementById('searchProduct').value;
                let kategori = e.target.value;
                loadProducts(query, kategori);
            });

            // Search Santri with autocomplete
            let santriSearchTimeout;
            document.getElementById('searchSantri').addEventListener('input', function (e) {
                let query = e.target.value;

                clearTimeout(santriSearchTimeout);

                if (query.length >= 2) {
                    // Show loading
                    document.getElementById('santriSuggestions').innerHTML =
                        '<div class="p-3 text-center"><div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">Loading...</span></div> <span class="ms-2">Mencari...</span></div>';
                    document.getElementById('santriSuggestions').style.display = 'block';

                    santriSearchTimeout = setTimeout(() => {
                        fetch(`/api/santri/search?q=${query}`)
                            .then(res => res.json())
                            .then(data => {
                                showSantriSuggestions(data);
                            })
                            .catch(err => {
                                console.error('Error searching santri:', err);
                                document.getElementById('santriSuggestions').innerHTML =
                                    '<div class="p-3 text-danger text-center"><i class="bi bi-exclamation-triangle"></i> Gagal mencari santri</div>';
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

            function showSantriSuggestions(santriList) {
                if (santriList.length === 0) {
                    document.getElementById('santriSuggestions').innerHTML =
                        '<div class="p-3 text-muted text-center"><i class="bi bi-search"></i> Santri tidak ditemukan</div>';
                    document.getElementById('santriSuggestions').style.display = 'block';
                    return;
                }

                let html = '';
                santriList.forEach(santri => {
                    let saldoClass = santri.saldo >= 0 ? 'text-success' : 'text-danger';
                    let statusBadge = '';
                    if (santri.status_hutang === 'diblokir') {
                        statusBadge = '<span class="badge bg-danger ms-2">Diblokir</span>';
                    }

                    html += `
                        <div class="p-2 border-bottom hover-bg-light" style="cursor: pointer;"
                             onclick='selectSantri(${JSON.stringify(santri)})'>
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong>${santri.nama}</strong>${statusBadge}<br>
                                    <small class="text-muted">${santri.nomor_induk} | ${santri.kelas_kamar}</small>
                                </div>
                                <small class="${saldoClass} fw-bold">Rp ${formatNumber(santri.saldo)}</small>
                            </div>
                        </div>
                    `;
                });

                let suggestionsDiv = document.getElementById('santriSuggestions');
                suggestionsDiv.innerHTML = html;
                suggestionsDiv.style.display = 'block';
            }

            function selectSantri(santri) {
                document.getElementById('santriId').value = santri.id;
                document.getElementById('santriName').textContent = santri.nama;
                document.getElementById('santriNomor').textContent = santri.nomor_induk;
                document.getElementById('searchSantri').value = santri.nama;
                document.getElementById('santriSaldo').textContent = `Rp ${formatNumber(santri.saldo)}`;
                document.getElementById('santriSaldo').className = santri.saldo >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold';
                document.getElementById('santriInfo').style.display = 'block';
                document.getElementById('santriSuggestions').style.display = 'none';
                checkFormValid();
            }

            function clearSantri() {
                document.getElementById('santriId').value = '';
                document.getElementById('searchSantri').value = '';
                document.getElementById('santriInfo').style.display = 'none';
                checkFormValid();
            }

            function addToCart(product, quantity = 1) {
                let existing = cart.find(item => item.product_id === product.id);
                if (existing) {
                    existing.quantity += quantity;
                } else {
                    cart.push({
                        product_id: product.id,
                        nama: product.nama_produk,
                        harga: product.harga,
                        quantity: quantity
                    });
                }
                updateCart();
            }

            function addManualItem() {
                let nama = document.getElementById('manualNama').value.trim();
                let harga = parseFloat(document.getElementById('manualHarga').value);
                let quantity = parseInt(document.getElementById('manualQuantity').value);

                if (!nama || !harga || harga <= 0 || !quantity || quantity <= 0) {
                    alert('Mohon lengkapi semua field dengan nilai yang valid');
                    return;
                }

                // Add as manual item (using negative ID to distinguish from database products)
                let manualId = 'manual_' + Date.now();
                cart.push({
                    product_id: manualId,
                    nama: nama,
                    harga: harga,
                    quantity: quantity,
                    is_manual: true
                });

                // Reset form
                document.getElementById('manualNama').value = '';
                document.getElementById('manualHarga').value = '';
                document.getElementById('manualQuantity').value = '1';
                hideManualEntry();
                updateCart();
            }

            function showManualEntry() {
                document.getElementById('manualEntryForm').style.display = 'block';
                document.getElementById('manualNama').focus();
            }

            function hideManualEntry() {
                document.getElementById('manualEntryForm').style.display = 'none';
            }

            function updateCart() {
                let html = '';
                totalAmount = 0;

                cart.forEach((item, index) => {
                    let subtotal = item.harga * item.quantity;
                    totalAmount += subtotal;

                    html += `
                        <div class="card mb-2 border-0 shadow-sm">
                            <div class="card-body p-2">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div class="flex-grow-1">
                                        <strong class="d-block">${item.nama}</strong>
                                        ${item.is_manual ? '<span class="badge bg-info">Manual</span>' : ''}
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Rp ${formatNumber(item.harga)} × ${item.quantity}</small>
                                    <strong class="text-primary">Rp ${formatNumber(subtotal)}</strong>
                                </div>
                                ${item.is_manual ? `
                                    <input type="hidden" name="manual_items[${index}][nama]" value="${item.nama}">
                                    <input type="hidden" name="manual_items[${index}][harga]" value="${item.harga}">
                                    <input type="hidden" name="manual_items[${index}][quantity]" value="${item.quantity}">
                                ` : `
                                    <input type="hidden" name="items[${index}][product_id]" value="${item.product_id}">
                                    <input type="hidden" name="items[${index}][quantity]" value="${item.quantity}">
                                `}
                            </div>
                        </div>
                    `;
                });

                document.getElementById('cartItems').innerHTML = html || '<p class="text-muted text-center py-3">Keranjang masih kosong</p>';
                document.getElementById('cartCount').textContent = cart.length;
                document.getElementById('totalAmount').textContent = `Rp ${formatNumber(totalAmount)}`;
                checkFormValid();
            }

            function removeFromCart(index) {
                cart.splice(index, 1);
                updateCart();
            }

            function clearCart() {
                cart = [];
                updateCart();
            }

            function checkFormValid() {
                let valid = document.getElementById('santriId').value &&
                    cart.length > 0 &&
                    document.getElementById('paymentMethod').value;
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

            document.getElementById('paymentMethod').addEventListener('change', checkFormValid);
        </script>
    @endpush
</x-app-layout>