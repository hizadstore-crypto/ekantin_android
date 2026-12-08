<x-app-layout>
    <style>
        .product-detail-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }

        .product-header {
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .product-title {
            font-weight: 700;
            font-size: 1.2rem;
            color: #212529;
            margin-bottom: 8px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f8f9fa;
            font-size: 0.85rem;
        }

        .info-label {
            color: #6c757d;
            font-weight: 500;
        }

        .info-value {
            color: #212529;
            font-weight: 600;
            text-align: right;
        }

        .section-title {
            font-weight: 700;
            font-size: 0.95rem;
            margin-bottom: 12px;
            color: #212529;
        }

        .transaction-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 8px;
            font-size: 0.8rem;
        }

        .transaction-date {
            color: #6c757d;
            font-size: 0.7rem;
        }
    </style>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">
        <!-- Product Info Card -->
        <div class="product-detail-card">
            <div class="product-header">
                <div class="product-title">{{ $product->nama_produk }}</div>
                <div class="d-flex gap-2">
                    <span class="badge {{ $product->stok > 0 ? 'bg-success' : 'bg-danger' }}">
                        {{ $product->stok > 0 ? 'Tersedia' : 'Habis' }}
                    </span>
                    <span class="badge bg-secondary">{{ ucfirst($product->kategori) }}</span>
                </div>
            </div>

            <div class="info-row">
                <span class="info-label">Kode Produk</span>
                <span class="info-value">{{ $product->kode_produk }}</span>
            </div>

            <div class="info-row">
                <span class="info-label">Harga</span>
                <span class="info-value" style="color: #198754;">Rp {{ number_format($product->harga, 0, ',', '.') }}</span>
            </div>

            <div class="info-row">
                <span class="info-label">Stok</span>
                <span class="info-value">
                    <span class="badge {{ $product->stok > 10 ? 'bg-success' : ($product->stok > 0 ? 'bg-warning text-dark' : 'bg-danger') }}">
                        {{ $product->stok }} unit
                    </span>
                </span>
            </div>

            <div class="info-row">
                <span class="info-label">Kategori</span>
                <span class="info-value">{{ ucfirst($product->kategori) }}</span>
            </div>

            @if($product->deskripsi)
            <div class="info-row">
                <span class="info-label">Deskripsi</span>
                <span class="info-value">{{ $product->deskripsi }}</span>
            </div>
            @endif
        </div>

        <!-- Recent Transactions -->
        @if($product->transactionDetails && $product->transactionDetails->count() > 0)
        <div class="product-detail-card">
            <div class="section-title">
                <i class="bi bi-clock-history"></i> Riwayat Transaksi Terakhir
            </div>

            @foreach($product->transactionDetails as $detail)
            @if($detail->transaction && $detail->transaction->santri)
            <div class="transaction-item">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div>
                        <strong>{{ $detail->transaction->santri->nama }}</strong>
                        <div class="transaction-date">
                            <i class="bi bi-calendar"></i> {{ $detail->created_at->format('d/m/Y H:i') }}
                        </div>
                    </div>
                    <div class="text-end">
                        <div><strong>{{ $detail->jumlah }} unit</strong></div>
                        <div style="color: #198754; font-weight: 600;">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
            @endif
            @endforeach
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="d-flex gap-2 mb-3">
            <a href="{{ route('products.index') }}" class="btn btn-secondary" style="border-radius: 8px; flex: 1;">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
            <a href="{{ route('products.edit', $product) }}" class="btn btn-warning" style="border-radius: 8px; flex: 1;">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <form action="{{ route('products.destroy', $product) }}" method="POST" style="flex: 1;" onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger w-100" style="border-radius: 8px;">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            </form>
            @endif
        </div>
    </div>
</x-app-layout>
