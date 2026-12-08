<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Harian</title>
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

        .info-box {
            margin: 10px 0;
            border: 1px solid #ddd;
            font-size: 10px;
        }

        .info-box table {
            width: 100%;
        }

        .info-box td {
            padding: 4px 8px;
            border: 1px solid #ddd;
        }

        .info-box td:first-child {
            font-weight: bold;
            width: 25%;
            background: #f5f5f5;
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
            font-size: 14px;
            font-weight: bold;
            color: #1976D2;
        }

        .section-title {
            font-size: 12px;
            font-weight: bold;
            margin: 15px 0 8px 0;
            color: #1976D2;
            border-bottom: 2px solid #2196F3;
            padding-bottom: 3px;
        }

        .breakdown-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .breakdown-col {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding-right: 10px;
        }

        .breakdown-col:last-child {
            padding-right: 0;
            padding-left: 10px;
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

        table.data-table tbody tr:hover {
            background-color: #f5f5f5;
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

        .text-danger {
            color: #c62828;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: bold;
        }

        .badge-deposit {
            background: #4caf50;
            color: white;
        }

        .badge-pembelian {
            background: #ff9800;
            color: white;
        }

        .badge-pembayaran {
            background: #2196F3;
            color: white;
        }

        .badge-penarikan {
            background: #f44336;
            color: white;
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
            font-size: 8px;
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
                    <strong>LAPORAN HARIAN</strong><br>
                    Tanggal: {{ $date }}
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
                <div class="value">{{ $summary['total_transactions'] ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Pemasukan</div>
                <div class="value">Rp {{ number_format($summary['total_income'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Pengeluaran</div>
                <div class="value">Rp {{ number_format($summary['total_outcome'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Saldo Bersih</div>
                <div class="value">Rp
                    {{ number_format(($summary['total_income'] ?? 0) - ($summary['total_outcome'] ?? 0), 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    <!-- Breakdown Section -->
    <div class="section-title">RINGKASAN PER JENIS TRANSAKSI & METODE PEMBAYARAN</div>
    <div class="breakdown-grid">
        <div class="breakdown-col">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Jenis Transaksi</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(['deposit' => 'Deposit', 'pembelian' => 'Pembelian', 'pembayaran_hutang' => 'Pembayaran Hutang', 'penarikan' => 'Penarikan'] as $key => $label)
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="text-center">{{ $breakdown[$key]['count'] ?? 0 }}</td>
                            <td class="text-right fw-bold">Rp
                                {{ number_format($breakdown[$key]['total'] ?? 0, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="breakdown-col">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Metode Pembayaran</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(['cash' => 'CASH', 'deposit' => 'DEPOSIT', 'hutang' => 'HUTANG'] as $key => $label)
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="text-center">{{ $payment_methods[$key]['count'] ?? 0 }}</td>
                            <td class="text-right fw-bold">Rp
                                {{ number_format($payment_methods[$key]['total'] ?? 0, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Transaction Details -->
    <div class="section-title">DETAIL TRANSAKSI</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 8%;">Waktu</th>
                <th style="width: 7%;">ID</th>
                <th style="width: 20%;">Santri</th>
                <th style="width: 15%;">Jenis</th>
                <th style="width: 10%;">Metode</th>
                <th style="width: 15%;" class="text-right">Jumlah</th>
                <th style="width: 15%;">Kasir</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions ?? [] as $transaction)
                <tr>
                    <td>{{ $transaction->created_at->format('H:i:s') }}</td>
                    <td>#{{ $transaction->id }}</td>
                    <td>{{ $transaction->santri->nama }}</td>
                    <td>
                        @php
                            $badgeClass = 'badge-deposit';
                            if (str_contains($transaction->transaction_type, 'pembelian'))
                                $badgeClass = 'badge-pembelian';
                            elseif (str_contains($transaction->transaction_type, 'pembayaran'))
                                $badgeClass = 'badge-pembayaran';
                            elseif (str_contains($transaction->transaction_type, 'penarikan'))
                                $badgeClass = 'badge-penarikan';
                        @endphp
                        <span
                            class="badge {{ $badgeClass }}">{{ ucfirst(str_replace('_', ' ', $transaction->transaction_type)) }}</span>
                    </td>
                    <td>{{ $transaction->payment_method ? strtoupper($transaction->payment_method) : '-' }}</td>
                    <td class="text-right fw-bold">Rp {{ number_format(abs($transaction->total_amount), 0, ',', '.') }}</td>
                    <td>{{ $transaction->kasir->name ?? 'N/A' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="color: #999;">Tidak ada transaksi</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signature Area -->
    <div style="margin-top: 30px; text-align: right;">
        <div style="display: inline-block; text-align: center; min-width: 200px;">
            <div>Kudus, {{ \Carbon\Carbon::parse($date)->isoFormat('DD MMMM Y') }}</div>
            <div class="signature-line">Petugas Koperasi</div>
        </div>
    </div>
</body>

</html>