<x-app-layout>
    <style>
        .filter-box {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }

        .transaction-card {
            background: white;
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 10px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }

        .transaction-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 8px;
        }

        .transaction-code {
            font-weight: 700;
            font-size: 0.85rem;
            color: #212529;
        }

        .transaction-date {
            font-size: 0.7rem;
            color: #6c757d;
        }

        .transaction-info {
            font-size: 0.8rem;
            color: #495057;
            margin-bottom: 4px;
        }

        .transaction-amount {
            font-weight: 700;
            font-size: 1rem;
        }

        .badge-type {
            font-size: 0.65rem;
            padding: 3px 8px;
            border-radius: 8px;
            font-weight: 600;
        }

        .loading-spinner {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 9999;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .loading-spinner.active {
            display: block;
        }

        .spinner-border-custom {
            width: 3rem;
            height: 3rem;
            border: 0.3rem solid #f3f3f3;
            border-top: 0.3rem solid #ffc107;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.3);
            z-index: 9998;
        }

        .overlay.active {
            display: block;
        }
    </style>

    <div class="overlay" id="loadingOverlay"></div>
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner-border-custom"></div>
        <div class="mt-2 text-center" style="font-size: 0.85rem; color: #666;">Memuat data...</div>
    </div>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">
        <!-- Filter Box -->
        <div class="filter-box">
            <form action="{{ route('transactions.history') }}" method="GET">
                <div class="row g-2">
                    <div class="col-6">
                        <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}" placeholder="Dari Tanggal">
                    </div>
                    <div class="col-6">
                        <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}" placeholder="Sampai Tanggal">
                    </div>
                    <div class="col-12">
                        <select name="type" class="form-select form-select-sm">
                            <option value="">Semua Tipe Transaksi</option>
                            <option value="deposit_masuk" {{ request('type') == 'deposit_masuk' ? 'selected' : '' }}>Deposit Masuk</option>
                            <option value="pembelian_cash" {{ request('type') == 'pembelian_cash' ? 'selected' : '' }}>Pembelian Cash</option>
                            <option value="pembelian_deposit" {{ request('type') == 'pembelian_deposit' ? 'selected' : '' }}>Pembelian Deposit</option>
                            <option value="pembelian_hutang" {{ request('type') == 'pembelian_hutang' ? 'selected' : '' }}>Pembelian Hutang</option>
                            <option value="pembayaran_hutang" {{ request('type') == 'pembayaran_hutang' ? 'selected' : '' }}>Pembayaran Hutang</option>
                            <option value="penarikan_saldo" {{ request('type') == 'penarikan_saldo' ? 'selected' : '' }}>Penarikan Saldo</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <input type="text" name="search" id="searchInput" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Cari kode transaksi atau nama santri...">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Transactions List -->
        @forelse($transactions as $transaction)
        <div class="transaction-card">
            <div class="transaction-header">
                <div>
                    <div class="transaction-code">{{ $transaction->transaction_code }}</div>
                    <div class="transaction-date">
                        <i class="bi bi-calendar"></i> {{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d/m/Y H:i') }}
                    </div>
                </div>
                <span class="badge-type
                    {{ $transaction->transaction_type == 'deposit_masuk' ? 'bg-success' : '' }}
                    {{ in_array($transaction->transaction_type, ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang']) ? 'bg-primary' : '' }}
                    {{ $transaction->transaction_type == 'pembayaran_hutang' ? 'bg-info' : '' }}
                    {{ $transaction->transaction_type == 'penarikan_saldo' ? 'bg-warning text-dark' : '' }}">
                    {{ str_replace('_', ' ', ucwords($transaction->transaction_type)) }}
                </span>
            </div>

            <div class="transaction-info">
                <i class="bi bi-person"></i> {{ $transaction->santri->nama ?? '-' }}
            </div>

            @if($transaction->details && $transaction->details->count() > 0)
            <div class="transaction-info">
                <i class="bi bi-bag"></i> {{ $transaction->details->count() }} item
            </div>
            @endif

            <div class="d-flex justify-content-between align-items-center">
                <div class="transaction-amount" style="color: {{ in_array($transaction->transaction_type, ['deposit_masuk']) ? '#198754' : '#dc3545' }}">
                    Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('transactions.receipt', $transaction->id) }}" class="btn btn-sm btn-info" style="border-radius: 8px;">
                        <i class="bi bi-receipt"></i>
                    </a>
                    <form action="{{ route('transactions.destroy', $transaction->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus transaksi ini? Data akan dihapus permanen dan saldo santri akan disesuaikan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" style="border-radius: 8px;">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-5" style="color: #999;">
            <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
            <p class="mt-3 mb-0">Tidak ada transaksi</p>
        </div>
        @endforelse

        @if($transactions->hasPages())
        <div class="d-flex justify-content-center mt-3">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>

    <script>
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const form = searchInput.closest('form');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const loadingOverlay = document.getElementById('loadingOverlay');

        function showLoading() {
            loadingSpinner.classList.add('active');
            loadingOverlay.classList.add('active');
        }

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                showLoading();
                form.submit();
            }, 500); // Search after 500ms of no typing
        });

        // Auto-submit when date or type changes
        document.querySelectorAll('input[name="start_date"], input[name="end_date"], select[name="type"]').forEach(element => {
            element.addEventListener('change', function() {
                showLoading();
                form.submit();
            });
        });

        // Before form submit, remove empty search value
        form.addEventListener('submit', function() {
            if (searchInput.value.trim() === '') {
                searchInput.value = '';
            }
            showLoading();
        });
    </script>
</x-app-layout>
