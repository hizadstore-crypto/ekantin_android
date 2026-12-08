<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Produk Terlaris</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #000;
            line-height: 1.4;
            margin: 1cm;
        }

        .header {
            margin-bottom: 10px;
            border-bottom: 3px solid #000;
            padding-bottom: 8px;
        }

        .header table {
            width: 100%;
        }

        .header .logo {
            width: 70px;
            height: 70px;
            border: 2px solid #000;
            background: #f0f0f0;
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            font-size: 10px;
            padding-top: 25px;
        }

        .header .title {
            text-align: left;
            padding-left: 15px;
        }

        .header h2 {
            font-size: 16px;
            margin-bottom: 3px;
        }

        .header .title p {
            font-size: 10px;
            margin: 2px 0;
        }

        .header .info {
            text-align: right;
            font-size: 10px;
            vertical-align: top;
        }

        .summary-box {
            margin: 15px 0;
            background: #e3f2fd;
            border: 2px solid #2196F3;
            border-radius: 4px;
            padding: 10px;
        }

        .summary-grid {
            display: table;
            width: 100%;
        }

        .summary-item {
            display: table-cell;
            text-align: center;
            padding: 5px;
            border-right: 1px solid #2196F3;
        }

        .summary-item:last-child {
            border-right: none;
        }

        .summary-item .label {
            font-size: 10px;
            color: #555;
            margin-bottom: 3px;
        }

        .summary-item .value {
            font-size: 13px;
            font-weight: bold;
            color: #1976D2;
        }

        .section-title {
            font-size: 10px;
            font-weight: bold;
            margin: 15px 0 8px 0;
            color: #1976D2;
            border-bottom: 2px solid #2196F3;
            padding-bottom: 3px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        table.data-table th {
            background: #1976D2;
            color: white;
            padding: 6px 8px;
            text-align: left;
            font-size: 10px;
            font-weight: bold;
            border: 1px solid #1565C0;
        }

        table.data-table td {
            padding: 5px 8px;
            border: 1px solid #ddd;
            font-size: 10px;
        }

        table.data-table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .text-success {
            color: #2e7d32;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }

        .badge-primary {
            background: #2196F3;
            color: white;
        }

        .badge-secondary {
            background: #757575;
            color: white;
        }

        .rank-1 {
            background: #ffd700;
            color: #000;
            padding: 3px 8px;
            border-radius: 3px;
            font-weight: bold;
        }

        .rank-2 {
            background: #c0c0c0;
            color: #000;
            padding: 3px 8px;
            border-radius: 3px;
            font-weight: bold;
        }

        .rank-3 {
            background: #cd7f32;
            color: #fff;
            padding: 3px 8px;
            border-radius: 3px;
            font-weight: bold;
        }

        .progress-bar {
            background: #e0e0e0;
            height: 12px;
            border-radius: 2px;
            position: relative;
            overflow: hidden;
        }

        .progress-fill {
            background: #4caf50;
            height: 100%;
            border-radius: 2px;
            display: inline-block;
        }

        .progress-text {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            font-size: 9px;
            font-weight: bold;
        }

        .category-grid {
            display: table;
            width: 100%;
            margin-top: 10px;
        }

        .category-item {
            display: table-cell;
            width: 25%;
            padding: 8px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            text-align: center;
        }

        .category-item .category-name {
            font-size: 10px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .category-item .category-value {
            font-size: 9px;
            margin: 2px 0;
        }

        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 9px;
            color: #777;
        }

        .signature-area {
            margin-top: 30px;
            display: table;
            width: 100%;
        }

        .signature-box {
            display: table-cell;
            text-align: center;
            padding: 10px;
        }

        .signature-line {
            margin-top: 50px;
            border-top: 1px solid #000;
            padding-top: 3px;
            font-size: 10px;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        <table>
            <tr>
                <td style="width: 80px; text-align: center; vertical-align: middle;">
                    @php
                        $logoPath = null;
                        $logoSetting = setting('logo');
                        if ($logoSetting) {
                            $storagePath = storage_path('app/public/' . $logoSetting);
                            if (file_exists($storagePath)) {
                                $logoPath = $storagePath;
                            }
                        }
                    @endphp
                    @if($logoPath)
                        <img src="{{ $logoPath }}" alt="Logo" style="max-width: 75px; max-height: 75px;">
                    @else
                        <div class="logo">LOGO<br>PESANTREN</div>
                    @endif
                </td>
                <td class="title">
                    <h2>{{ strtoupper(setting('pesantren_name', 'PONDOK PESANTREN')) }}</h2>
                    <p>
                        @if(setting('pesantren_address'))
                            {{ setting('pesantren_address') }}<br>
                        @endif
                        @if(setting('pesantren_phone'))
                            Telp: {{ setting('pesantren_phone') }}
                        @endif
                        @if(setting('pesantren_email'))
                            | Email: {{ setting('pesantren_email') }}
                        @endif
                    </p>
                </td>
                <td class="info" style="width: 200px;">
                    <strong>LAPORAN PRODUK TERLARIS</strong><br>
                    Periode: {{ $period_label }}
                    @if(request('kategori'))
                        <br>Kategori: {{ ucfirst(request('kategori')) }}
                    @endif
                    <br>
                    Dicetak: {{ now()->format('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <!-- Summary Box -->
    <div class="summary-box">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Produk Terjual</div>
                <div class="value">{{ number_format($summary['total_products_sold'] ?? 0) }} Unit</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Penjualan</div>
                <div class="value">Rp {{ number_format($summary['total_revenue'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Jumlah Transaksi</div>
                <div class="value">{{ $summary['total_transactions'] ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Produk Berbeda</div>
                <div class="value">{{ $summary['unique_products'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <!-- Top Products Table -->
    <div class="section-title">DAFTAR PRODUK TERLARIS</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">Rank</th>
                <th style="width: 10%;">Kode</th>
                <th style="width: 28%;">Nama Produk</th>
                <th style="width: 10%;">Kategori</th>
                <th style="width: 12%;" class="text-right">Harga</th>
                <th style="width: 10%;" class="text-center">Qty</th>
                <th style="width: 13%;" class="text-right">Total</th>
                <th style="width: 10%;" class="text-center">%</th>
            </tr>
        </thead>
        <tbody>
            @forelse($top_products ?? [] as $index => $product)
                @php
                    $percentage = $summary['total_revenue'] > 0 ? ($product->total_revenue / $summary['total_revenue'] * 100) : 0;
                @endphp
                <tr>
                    <td class="text-center">
                        @if($index == 0)
                            <span class="rank-1">🥇 1</span>
                        @elseif($index == 1)
                            <span class="rank-2">🥈 2</span>
                        @elseif($index == 2)
                            <span class="rank-3">🥉 3</span>
                        @else
                            <strong>{{ $index + 1 }}</strong>
                        @endif
                    </td>
                    <td>{{ $product->kode_produk }}</td>
                    <td><strong>{{ $product->nama_produk }}</strong></td>
                    <td>
                        <span class="badge badge-secondary">{{ ucfirst($product->kategori) }}</span>
                    </td>
                    <td class="text-right fw-bold">Rp {{ number_format($product->harga, 0, ',', '.') }}</td>
                    <td class="text-center">
                        <span class="badge badge-primary">{{ number_format($product->total_quantity) }}</span>
                    </td>
                    <td class="text-right fw-bold text-success">
                        Rp {{ number_format($product->total_revenue, 0, ',', '.') }}
                    </td>
                    <td>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: {{ $percentage }}%;"></div>
                            <div class="progress-text">{{ number_format($percentage, 1) }}%</div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="color: #999; padding: 15px;">
                        Tidak ada data penjualan untuk periode ini
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Category Breakdown -->
    @if(isset($category_breakdown) && count($category_breakdown) > 0)
        <div class="section-title">BREAKDOWN PER KATEGORI</div>
        <div class="category-grid">
            @foreach($category_breakdown as $category => $data)
                <div class="category-item">
                    <div class="category-name">{{ $category }}</div>
                    <div class="category-value"><strong>Qty:</strong> {{ number_format($data['quantity']) }} unit</div>
                    <div class="category-value"><strong>Revenue:</strong> Rp {{ number_format($data['revenue'], 0, ',', '.') }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Insights -->
    @if(isset($top_products) && count($top_products) > 0)
        <div style="margin-top: 15px; padding: 8px; background: #e8f5e9; border-left: 3px solid #4caf50;">
            <strong style="font-size: 10px; color: #2e7d32;">INSIGHT:</strong>
            <ul style="margin: 5px 0 0 15px; font-size: 9px; line-height: 1.6;">
                <li>Produk terlaris: <strong>{{ $top_products[0]->nama_produk ?? '-' }}</strong> dengan
                    {{ number_format($top_products[0]->total_quantity ?? 0) }} unit terjual
                </li>
                <li>Total revenue dari top 3 produk: <strong>Rp
                        {{ number_format(($top_products[0]->total_revenue ?? 0) + ($top_products[1]->total_revenue ?? 0) + ($top_products[2]->total_revenue ?? 0), 0, ',', '.') }}</strong>
                </li>
                <li>Rata-rata harga produk terlaris: <strong>Rp
                        {{ number_format($top_products->avg('harga'), 0, ',', '.') }}</strong></li>
            </ul>
        </div>
    @endif
    </table>

    <!-- Signature Area -->
    <div style="margin-top: 30px; text-align: right;">
        <div style="display: inline-block; text-align: center; min-width: 200px;">
            <div>Kudus, {{ now()->isoFormat('DD MMMM Y') }}</div>
            <div class="signature-line">Petugas Koperasi</div>
        </div>
    </div>
</body>

</html>