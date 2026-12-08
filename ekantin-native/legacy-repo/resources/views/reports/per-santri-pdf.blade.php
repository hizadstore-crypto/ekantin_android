<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi Santri</title>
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
            border: none;
            border-collapse: collapse;
        }

        .header td {
            border: none;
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

        .info-box {
            border: 1px solid #000;
            padding: 10px;
            margin-bottom: 10px;
        }

        .info-box table {
            width: 100%;
            font-size: 10px;
        }

        .info-box td {
            padding: 3px 0;
        }

        .summary-box {
            background: #e3f2fd;
            border: 1px solid #2196F3;
            padding: 8px;
            margin-bottom: 10px;
        }

        .summary-box table {
            width: 100%;
        }

        .summary-box td {
            text-align: center;
            padding: 5px;
            border-left: 1px solid #2196F3;
        }

        .summary-box td:first-child {
            border-left: none;
        }

        .summary-box strong {
            display: block;
            margin-bottom: 3px;
        }

        .table-title {
            background: #2196F3;
            color: white;
            padding: 6px 10px;
            font-weight: bold;
            font-size: 13px;
        }

        table.transactions {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }

        table.transactions thead {
            background: #1976D2;
            color: white;
        }

        table.transactions th {
            padding: 6px 4px;
            border: 1px solid #0D47A1;
            font-size: 13px;
            text-align: center;
        }

        table.transactions td {
            padding: 5px 4px;
            border: 1px solid #ddd;
            font-size: 13px;
        }

        table.transactions tbody tr:nth-child(even) {
            background: #f5f5f5;
        }

        table.transactions tfoot {
            background: #e3f2fd;
            font-weight: bold;
        }

        table.transactions tfoot td {
            border: 1px solid #2196F3;
            padding: 6px 8px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .text-success {
            color: #2e7d32;
        }

        .text-danger {
            color: #c62828;
        }

        .signature-area {
            display: table;
            width: 100%;
            margin-top: 30px;
            margin-bottom: 20px;
        }

        .signature-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 10px;
        }

        .signature-line {
            margin-top: 60px;
            padding-top: 5px;
            border-top: 1px solid #000;
            font-weight: bold;
        }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #666;
            padding: 10px 0;
            border-top: 1px solid #ddd;
        }

        .footer p {
            margin: 2px 0;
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
                    <strong>LAPORAN TRANSAKSI</strong><br>
                    Periode: {{ $periodLabel }}
                    <br>
                    Dicetak: {{ now()->format('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <!-- Info Santri -->
    <div class="info-box">
        <table>
            <tr>
                <td style="width: 15%;"><strong>NAMA</strong></td>
                <td style="width: 35%;">: {{ $santri->nama }}</td>
                <td style="width: 15%;"><strong>SALDO</strong></td>
                <td style="width: 35%;">: <strong class="{{ $santri->saldo >= 0 ? 'text-success' : 'text-danger' }}">Rp
                        {{ number_format($santri->saldo, 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td><strong>NO. INDUK</strong></td>
                <td>: {{ $santri->nomor_induk }}</td>
                <td><strong>KELAS/KAMAR</strong></td>
                <td>: {{ $santri->kelas_kamar }}</td>
            </tr>
            <tr>
                <td><strong>ORANG TUA</strong></td>
                <td colspan="3">: {{ $santri->nama_orang_tua }} ({{ $santri->no_hp_orang_tua }})</td>
            </tr>
        </table>
    </div>

    <!-- Summary -->
    <div class="summary-box">
        <table>
            <tr>
                <td>
                    <strong>TOTAL TRANSAKSI</strong>
                    <span style="font-size: 16px; font-weight: bold;">{{ $summary['total_transactions'] ?? 0 }}</span>
                </td>
                <td>
                    <strong>TOTAL TITIPAN</strong>
                    <span style="font-size: 14px; color: #2e7d32;">Rp
                        {{ number_format($summary['total_deposit'] ?? 0, 0, ',', '.') }}</span>
                </td>
                <td>
                    <strong>TOTAL PEMBELIAN</strong>
                    <span style="font-size: 14px; color: #c62828;">Rp
                        {{ number_format($summary['total_purchase'] ?? 0, 0, ',', '.') }}</span>
                </td>
                <td>
                    <strong>HUTANG TERBAYAR</strong>
                    <span style="font-size: 14px; color: #1565c0;">Rp
                        {{ number_format($summary['total_payment'] ?? 0, 0, ',', '.') }}</span>
                </td>
            </tr>
        </table>
    </div>

    <!-- Transactions Table -->
    <div class="table-title">RIWAYAT TRANSAKSI</div>
    <table class="transactions">
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th style="width: 12%;">TANGGAL</th>
                <th style="width: 15%;">KETERANGAN</th>
                <th style="width: 29%;">DETAIL PRODUK</th>
                <th style="width: 8%;">JENIS</th>
                <th style="width: 10%;">DEBIT</th>
                <th style="width: 10%;">KREDIT</th>
                <th style="width: 11%;">SALDO</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background: #fdfae3;">
                <td colspan="4" class="text-right"><strong>SALDO PINDAHAN / AWAL</strong></td>
                <td class="text-center">-</td>
                <td class="text-right"><strong>-</strong></td>
                <td class="text-right"><strong>-</strong></td>
                <td class="text-right"><strong>{{ number_format($startingBalance, 2, ',', '.') }}</strong></td>
            </tr>
            @forelse($transactions as $index => $transaction)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d/m/Y') }}
                    </td>
                    <td>
                        {{ $transaction->keterangan ?? '-' }}
                    </td>
                    <td style="font-size: 12px; line-height: 1.5;">
                        @if($transaction->details && $transaction->details->count() > 0)
                            @foreach($transaction->details as $detail)
                                <div style="margin-bottom: 2px;">
                                    • {{ $detail->product->nama_produk ?? $detail->nama_produk ?? 'Produk Dihapus' }}
                                    ({{ $detail->quantity }}x @ Rp {{ number_format($detail->harga, 0, ',', '.') }})
                                </div>
                            @endforeach
                        @else
                            <span style="color: #999;">-</span>
                        @endif
                    </td>
                    <td class="text-center">
                        {{ $transaction->payment_method ? strtoupper($transaction->payment_method) : '-' }}
                    </td>
                    <td class="text-right {{ in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']) ? 'text-success' : '' }}"
                        style="font-weight: bold;">
                        @if(in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']))
                            {{ number_format(abs($transaction->total_amount), 2, ',', '.') }}
                        @endif
                    </td>
                    <td class="text-right {{ !in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']) ? 'text-danger' : '' }}"
                        style="font-weight: bold;">
                        @if(!in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']))
                            {{ number_format(abs($transaction->total_amount), 2, ',', '.') }}
                        @endif
                    </td>
                    <td class="text-right {{ $transaction->saldo_sesudah >= 0 ? 'text-success' : 'text-danger' }}"
                        style="font-weight: bold;">
                        {{ number_format($transaction->saldo_sesudah, 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 20px;">Tidak ada transaksi</td>
                </tr>
            @endforelse
        </tbody>
        @if(count($transactions) > 0)
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right">TOTAL:</td>
                    <td class="text-right text-success">
                        {{ number_format($transactions->whereIn('transaction_type', ['deposit_masuk', 'pembayaran_hutang'])->sum(function ($t) {
            return abs($t->total_amount); }), 2, ',', '.') }}
                    </td>
                    <td class="text-right text-danger">
                        {{ number_format($transactions->whereNotIn('transaction_type', ['deposit_masuk', 'pembayaran_hutang'])->sum(function ($t) {
            return abs($t->total_amount); }), 2, ',', '.') }}
                    </td>
                    <td class="text-right {{ $santri->saldo >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ number_format($santri->saldo, 2, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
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