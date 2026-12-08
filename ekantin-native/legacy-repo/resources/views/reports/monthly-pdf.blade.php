<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Bulanan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #000;
            line-height: 1.5;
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
            text-align: center;
            vertical-align: middle;
            padding: 5px;
        }

        .header .logo img {
            max-width: 70px;
            max-height: 70px;
            object-fit: contain;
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
            font-size: 12px;
            color: #555;
            margin-bottom: 3px;
        }

        .summary-item .value {
            font-size: 14px;
            font-weight: bold;
            color: #1976D2;
        }

        .stats-grid {
            display: table;
            width: 100%;
            margin: 10px 0;
        }

        .stats-item {
            display: table-cell;
            width: 33.33%;
            padding: 8px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            text-align: center;
        }

        .stats-item .label {
            font-size: 11px;
            color: #777;
        }

        .stats-item .value {
            font-size: 13px;
            font-weight: bold;
            margin-top: 2px;
        }

        .stats-item.success .value {
            color: #2e7d32;
        }

        .stats-item.info .value {
            color: #0288d1;
        }

        .stats-item.danger .value {
            color: #c62828;
        }

        .section-title {
            font-size: 13px;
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
            font-size: 12px;
            font-weight: bold;
            border: 1px solid #1565C0;
        }

        table.data-table td {
            padding: 5px 8px;
            border: 1px solid #ddd;
            font-size: 12px;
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

        .two-column {
            display: table;
            width: 100%;
            margin-top: 10px;
        }

        .column {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding-right: 5px;
        }

        .column:last-child {
            padding-right: 0;
            padding-left: 5px;
        }

        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 7px;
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

        .page-break {
            page-break-after: always;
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
                    <strong>LAPORAN BULANAN</strong><br>
                    Periode: {{ $period }}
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
                <div class="label">Total Transaksi</div>
                <div class="value">{{ $report->total_transactions ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Pemasukan</div>
                <div class="value">Rp {{ number_format($report->total_income ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Pengeluaran</div>
                <div class="value">Rp {{ number_format($report->total_outcome ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Saldo Bersih</div>
                <div class="value">Rp
                    {{ number_format(($report->total_income ?? 0) - ($report->total_outcome ?? 0), 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Stats -->
    <div class="stats-grid">
        <div class="stats-item success">
            <div class="label">TOTAL DEPOSIT</div>
            <div class="value">Rp {{ number_format($report->total_deposit ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="stats-item info">
            <div class="label">TOTAL PENJUALAN</div>
            <div class="value">Rp {{ number_format($report->total_sales ?? 0, 0, ',', '.') }}</div>
        </div>
        <div class="stats-item danger">
            <div class="label">HUTANG TERTUNGGAK</div>
            <div class="value">Rp {{ number_format($report->outstanding_debt ?? 0, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Daily Breakdown -->
    <div class="section-title">BREAKDOWN HARIAN</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="text-center">Transaksi</th>
                <th class="text-right">Deposit</th>
                <th class="text-right">Penjualan</th>
                <th class="text-right">Pembayaran</th>
                <th class="text-right">Penarikan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($daily_breakdown ?? [] as $day)
                <tr>
                    <td>{{ is_array($day) ? $day['date'] : $day->date }}</td>
                    <td class="text-center">{{ is_array($day) ? $day['count'] : $day->count }}</td>
                    <td class="text-right">Rp
                        {{ number_format(is_array($day) ? $day['deposit'] : $day->deposit, 0, ',', '.') }}
                    </td>
                    <td class="text-right">Rp {{ number_format(is_array($day) ? $day['sales'] : $day->sales, 0, ',', '.') }}
                    </td>
                    <td class="text-right">Rp
                        {{ number_format(is_array($day) ? $day['payment'] : $day->payment, 0, ',', '.') }}
                    </td>
                    <td class="text-right">Rp
                        {{ number_format(is_array($day) ? $day['withdrawal'] : $day->withdrawal, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #999;">Tidak ada data</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Top Products -->
    <div class="section-title">TOP 10 PRODUK TERLARIS</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th>Nama Produk</th>
                <th class="text-center" style="width: 15%;">Terjual</th>
                <th class="text-right" style="width: 25%;">Total Penjualan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($top_products ?? [] as $index => $product)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $product->nama }}</td>
                    <td class="text-center">{{ $product->quantity }}</td>
                    <td class="text-right fw-bold">Rp {{ number_format($product->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center" style="color: #999;">Tidak ada data</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signature Area -->
    <div style="margin-top: 30px; text-align: right;">
        <div style="display: inline-block; text-align: center; min-width: 200px;">
            <div>Kudus, {{ \Carbon\Carbon::parse($month . '-01')->isoFormat('MMMM Y') }}</div>
            <div class="signature-line">Petugas Koperasi</div>
        </div>
    </div>
</body>

</html>