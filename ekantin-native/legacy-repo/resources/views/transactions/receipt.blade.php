<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Transaksi #{{ $transaction->id }}</title>
    <style>
        @media print {
            body { margin: 0; }
            .no-print { display: none; }
        }
        body {
            font-family: 'Courier New', monospace;
            width: 300px;
            margin: 0 auto;
            padding: 20px;
        }
        .receipt {
            border: 1px dashed #000;
            padding: 15px;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .header h2 { margin: 0; font-size: 16px; font-weight: bold; }
        .header p { margin: 3px 0; font-size: 11px; }
        .info { margin-bottom: 10px; font-size: 11px; }
        .info div { margin: 3px 0; }
        .separator { border-bottom: 1px dashed #000; margin: 10px 0; }
        .items {
            margin: 10px 0;
        }
        .item {
            font-size: 11px;
            margin: 5px 0;
        }
        .item-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            border-bottom: 1px solid #000;
            padding-bottom: 3px;
            margin-bottom: 5px;
        }
        .item-row {
            margin: 3px 0;
        }
        .item-name {
            font-weight: bold;
        }
        .item-detail {
            display: flex;
            justify-content: space-between;
            padding-left: 10px;
        }
        .total {
            font-size: 13px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            padding-top: 10px;
            border-top: 1px dashed #000;
        }
        .saldo-info {
            font-size: 11px;
            border-top: 1px dashed #000;
            padding-top: 8px;
            margin-top: 8px;
        }
        .saldo-row {
            display: flex;
            justify-content: space-between;
            margin: 3px 0;
        }
        .footer {
            text-align: center;
            margin-top: 10px;
            font-size: 10px;
            border-top: 1px dashed #000;
            padding-top: 10px;
        }
        .print-btn {
            text-align: center;
            margin: 20px 0;
        }
        button {
            padding: 10px 20px;
            font-size: 14px;
            cursor: pointer;
            margin: 0 5px;
        }
    </style>
</head>
<body>
    <div class="print-btn no-print">
        <button onclick="window.print()">🖨️ Cetak</button>
        <button onclick="window.history.back()">❌ Tutup</button>
    </div>

    <div class="receipt">
        <div class="header">
            <h2>{{ strtoupper(setting('pesantren_name', 'PONDOK PESANTREN')) }}</h2>
            <p>{{ setting('pesantren_address', 'Alamat Pesantren') }}</p>
            <p>Telp: {{ setting('pesantren_phone', '-') }}</p>
        </div>

        <div class="info">
            <div>No: {{ $transaction->transaction_code }}</div>
            <div>{{ $transaction->transaction_date->format('d/m/Y H:i') }}</div>
            <div>Kasir: {{ $transaction->kasir->name ?? 'N/A' }}</div>
        </div>

        <div class="separator"></div>

        @if($transaction->santri)
        <div class="info">
            <div>Santri: {{ $transaction->santri->nama }}</div>
            <div>NIS: {{ $transaction->santri->nomor_induk }}</div>
            <div>Jenis: {{ strtoupper(str_replace('_', ' ', $transaction->transaction_type)) }}</div>
        </div>
        @else
        <div class="info">
            <div>Santri: -</div>
            <div>Jenis: {{ strtoupper(str_replace('_', ' ', $transaction->transaction_type)) }}</div>
        </div>
        @endif

        @if(in_array($transaction->transaction_type, ['pembelian_cash', 'pembelian_deposit', 'pembelian_hutang']) && $transaction->details->count() > 0)
        <div class="separator"></div>
        <div class="items">
            <div class="item-header">
                <span>Item</span>
                <span>Total</span>
            </div>
            @foreach($transaction->details as $detail)
            <div class="item-row">
                <div class="item-name">{{ $detail->nama_produk }}</div>
                <div class="item-detail">
                    <span>{{ $detail->quantity }} x Rp {{ number_format($detail->harga, 0, ',', '.') }}</span>
                    <span>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <div class="total">
            <span>TOTAL</span>
            <span>Rp {{ number_format(abs($transaction->total_amount), 0, ',', '.') }}</span>
        </div>

        @if($transaction->payment_method)
        <div style="font-size: 11px; text-align: center;">
            Pembayaran: {{ strtoupper($transaction->payment_method) }}
        </div>
        @endif

        <div class="saldo-info">
            <div class="saldo-row">
                <span>Saldo Awal</span>
                <span>Rp {{ number_format($transaction->saldo_sebelum, 0, ',', '.') }}</span>
            </div>
            <div class="saldo-row">
                <span>Saldo Akhir</span>
                <span><strong>Rp {{ number_format($transaction->saldo_sesudah, 0, ',', '.') }}</strong></span>
            </div>
        </div>

        @if($transaction->keterangan)
        <div style="font-size: 10px; margin: 10px 0; border-top: 1px dashed #000; padding-top: 8px;">
            <strong>Ket:</strong> {{ $transaction->keterangan }}
        </div>
        @endif

        <div class="footer">
            <p>{{ setting('footer_text', 'Terima kasih') }}</p>
            <p style="margin-top: 5px;">{{ $transaction->transaction_date->format('d/m/Y H:i:s') }}</p>
            <p style="margin-top: 5px; font-size: 9px;">Simpan struk sebagai bukti</p>
        </div>
    </div>
</body>
</html>
