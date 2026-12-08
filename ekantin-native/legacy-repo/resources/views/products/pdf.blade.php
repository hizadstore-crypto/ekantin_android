<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Daftar Produk</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            padding: 0;
            margin: 0;
            line-height: 1.4;
        }

        .header {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #000;
        }

        .header table {
            width: 100%;
            border: none;
            border-collapse: collapse;
        }

        .header td {
            border: none;
            vertical-align: top;
        }

        .header h2 {
            margin: 0 0 5px 0;
            font-size: 16px;
        }

        .header p {
            margin: 2px 0;
            font-size: 10px;
        }

        .info-row {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .info-item {
            display: table-cell;
            width: 50%;
            font-size: 9px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        th {
            background-color: #e0e0e0;
            color: #000;
            font-weight: bold;
            padding: 6px 4px;
            text-align: center;
            font-size: 9px;
            border: 1px solid #000;
        }

        td {
            padding: 5px 4px;
            border: 1px solid #000;
            font-size: 9px;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }

        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }

        .badge-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        .badge-warning {
            background-color: #fff3cd;
            color: #856404;
        }

        .summary {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-top: 15px;
        }

        .summary-row {
            display: table;
            width: 100%;
            margin-bottom: 5px;
        }

        .summary-label {
            display: table-cell;
            width: 70%;
            font-weight: bold;
        }

        .summary-value {
            display: table-cell;
            width: 30%;
            text-align: right;
            font-weight: bold;
            color: #4CAF50;
        }

        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #000;
            font-size: 8px;
            color: #666;
            text-align: center;
        }

        .kategori-group {
            margin-top: 10px;
            margin-bottom: 5px;
            padding: 4px 8px;
            background-color: #e9ecef;
            font-weight: bold;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 80px; text-align: center;">
                    @php
                        $logoPath = null;
                        $logoSetting = setting('logo');
                        if($logoSetting) {
                            $storagePath = storage_path('app/public/' . $logoSetting);
                            if(file_exists($storagePath)) {
                                $logoPath = $storagePath;
                            }
                        }
                    @endphp
                    @if($logoPath)
                        <img src="{{ $logoPath }}" alt="Logo" style="max-width: 70px; max-height: 70px;">
                    @else
                        <div style="width: 70px; height: 70px; border: 2px solid #000; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 10px; text-align: center; background: #f0f0f0; padding: 5px; margin: 0 auto;">
                            LOGO<br>PESANTREN
                        </div>
                    @endif
                </td>
                <td style="padding-left: 15px;">
                    <h2>{{ setting('pesantren_name', 'PONDOK PESANTREN') }}</h2>
                    <p>{{ setting('pesantren_address', 'Alamat Pesantren') }}</p>
                    @if(setting('pesantren_phone'))
                    <p>Telp: {{ setting('pesantren_phone') }}
                    @endif
                    @if(setting('pesantren_email'))
                        | Email: {{ setting('pesantren_email') }}
                    @endif
                    </p>
                </td>
                <td style="width: 200px; text-align: right; font-size: 10px;">
                    <strong>DAFTAR PRODUK KANTIN</strong><br>
                    Dicetak: {{ date('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 12%;">Kode</th>
                <th style="width: 30%;">Nama Produk</th>
                <th style="width: 13%;">Kategori</th>
                <th style="width: 13%;" class="text-right">Harga</th>
                <th style="width: 10%;" class="text-center">Stok</th>
                <th style="width: 17%;" class="text-right">Nilai Stok</th>
            </tr>
        </thead>
        <tbody>
            @php
                $currentKategori = null;
                $no = 1;
            @endphp
            @foreach($products as $product)
                @if($currentKategori !== $product->kategori)
                    @php $currentKategori = $product->kategori; @endphp
                    <tr>
                        <td colspan="7" class="kategori-group">{{ strtoupper($product->kategori ?? 'LAINNYA') }}</td>
                    </tr>
                @endif
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td>{{ $product->kode_produk }}</td>
                    <td>{{ $product->nama_produk }}</td>
                    <td>{{ $product->kategori ?? '-' }}</td>
                    <td class="text-right">Rp {{ number_format($product->harga, 0, ',', '.') }}</td>
                    <td class="text-center">
                        @if($product->stok > 10)
                            <span class="badge badge-success">{{ $product->stok }}</span>
                        @elseif($product->stok > 0)
                            <span class="badge badge-warning">{{ $product->stok }}</span>
                        @else
                            <span class="badge badge-danger">{{ $product->stok }}</span>
                        @endif
                    </td>
                    <td class="text-right">Rp {{ number_format($product->harga * $product->stok, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="summary">
        <div class="summary-row">
            <div class="summary-label">Total Produk:</div>
            <div class="summary-value">{{ $totalProducts }} item</div>
        </div>
        <div class="summary-row">
            <div class="summary-label">Total Nilai Stok:</div>
            <div class="summary-value">Rp {{ number_format($totalNilai, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="footer">
        <p>Dicetak oleh: {{ Auth::user()->name }} | {{ setting('app_name', 'Sistem Kantin Pesantren') }}</p>
        <p>Dokumen ini dicetak secara otomatis dan tidak memerlukan tanda tangan</p>
    </div>
</body>
</html>
