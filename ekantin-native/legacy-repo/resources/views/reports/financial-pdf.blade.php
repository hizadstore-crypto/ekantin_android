<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Ringkasan Finansial</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            margin: 0;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #444;
            padding-bottom: 10px;
        }

        .header h2 {
            margin: 0;
            color: #000;
        }

        .period {
            font-style: italic;
            color: #666;
            margin-top: 5px;
        }

        .section-title {
            background: #f4f4f4;
            padding: 8px;
            font-weight: bold;
            border-left: 4px solid #333;
            margin: 20px 0 10px 0;
        }

        .grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .grid td {
            width: 50%;
            vertical-align: top;
            padding: 5px;
        }

        .card {
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
        }

        .card-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #777;
            margin-bottom: 5px;
        }

        .card-value {
            font-size: 18px;
            font-weight: bold;
        }

        .text-success {
            color: #28a745;
        }

        .text-danger {
            color: #dc3545;
        }

        .text-primary {
            color: #007bff;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table.data-table th {
            background: #eee;
            text-align: left;
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }

        table.data-table td {
            padding: 8px;
            border-bottom: 1px solid #eee;
        }

        .footer {
            margin-top: 50px;
            text-align: right;
            font-size: 11px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h2>LAPORAN RINGKASAN FINANSIAL</h2>
        <div class="period">Periode: {{ $periodLabel }}</div>
        <div>Dicetak pada: {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <div class="section-title">IKHTISAR KAS</div>
    <table class="grid">
        <tr>
            <td>
                <div class="card">
                    <div class="card-label">Total Pemasukan</div>
                    <div class="card-value text-success">Rp {{ number_format($summary['total_income'], 0, ',', '.') }}
                    </div>
                </div>
            </td>
            <td>
                <div class="card">
                    <div class="card-label">Total Pengeluaran</div>
                    <div class="card-value text-danger">Rp {{ number_format($summary['total_expense'], 0, ',', '.') }}
                    </div>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="card" style="text-align: center;">
                    <div class="card-label">Saldo Bersih (Net)</div>
                    <div class="card-value text-primary">Rp
                        {{ number_format($summary['total_income'] - $summary['total_expense'], 0, ',', '.') }}
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">RINCIAN TRANSAKSI (PERIODE INI)</div>
    <table class="data-table">
        <tr>
            <td>Pemasukan Penjualan</td>
            <td style="text-align: right;">Rp {{ number_format($summary['sales_income'], 0, ',', '.') }}</td>
            <td style="color: #666; font-size: 10px;">({{ $summary['sales_count'] }} Transaksi)</td>
        </tr>
        <tr>
            <td>Pemasukan Deposit</td>
            <td style="text-align: right;">Rp {{ number_format($summary['deposit_income'], 0, ',', '.') }}</td>
            <td style="color: #666; font-size: 10px;">({{ $summary['deposit_count'] }} Transaksi)</td>
        </tr>
    </table>

    <div class="section-title">KESEHATAN PIUTANG (SAAT INI)</div>
    <table class="data-table">
        <tr>
            <td>Total Santri Aktif</td>
            <td style="text-align: right;">{{ $summary['active_santri'] }} Orang</td>
        </tr>
        <tr>
            <td>Total Hutang Belum Terbayar</td>
            <td style="text-align: right; color: #dc3545; font-weight: bold;">Rp
                {{ number_format($summary['total_debt'], 0, ',', '.') }}
            </td>
        </tr>
        <tr>
            <td>Jumlah Santri Berhutang</td>
            <td style="text-align: right;">{{ $summary['debt_count'] }} Orang</td>
        </tr>
    </table>

    </table>

    <div class="footer">
        {{ setting('kota', 'Jekulo') }}, {{ now()->isoFormat('D MMMM Y') }}<br><br><br><br>
        ( ____________________ )<br>
        Bendahara Kantin
    </div>
</body>

</html>