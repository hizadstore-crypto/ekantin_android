<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Saldo Santri</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .header {
            margin-bottom: 15px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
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
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 10px;
            text-align: center;
            background: #f0f0f0;
        }

        .header h2 {
            margin: 0 0 5px 0;
            font-size: 16px;
        }

        .header p {
            margin: 2px 0;
            font-size: 10px;
        }

        .info {
            margin-bottom: 10px;
            font-size: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px 4px;
            text-align: left;
        }

        th {
            background: #e0e0e0;
            font-weight: bold;
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .positive {
            color: #198754;
        }

        .negative {
            color: #dc3545;
        }

        .summary-box {
            background: #f8f9fa;
            border: 1px solid #000;
            padding: 8px;
            margin-bottom: 10px;
        }

        .summary-item {
            display: inline-block;
            margin-right: 20px;
            font-size: 10px;
        }
    </style>
</head>

<body>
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
                    <strong>LAPORAN SALDO SANTRI</strong><br>
                    Dicetak: {{ now()->format('d/m/Y H:i') }}
                </td>
            </tr>
        </table>
    </div>

    <div class="info">
        Filter: {{ request('status') ? ucfirst(request('status')) : 'Semua Status' }} |
        {{ request('active') === '1' ? 'Aktif' : (request('active') === '0' ? 'Tidak Aktif' : 'Semua') }}
    </div>

    <div class="summary-box">
        <div class="summary-item"><strong>Total Santri:</strong> {{ $summary['total'] }}</div>
        <div class="summary-item"><strong>Total Saldo Positif:</strong>
            <span class="positive">Rp {{ number_format($summary['total_positive'], 0, ',', '.') }}</span>
        </div>
        <div class="summary-item"><strong>Total Saldo Minus:</strong>
            <span class="negative">Rp {{ number_format(abs($summary['total_negative']), 0, ',', '.') }}</span>
        </div>
        <div class="summary-item"><strong>Jml. Santri Minus:</strong> {{ $summary['negative_count'] }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NIS</th>
                <th width="35%">Nama Santri</th>
                <th width="20%">Kelas/Kamar</th>
                <th width="15%" class="text-right">Saldo</th>
                <th width="10%" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($santri as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->nomor_induk }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ $item->kelas_kamar }}</td>
                    <td class="text-right {{ $item->saldo >= 0 ? 'positive' : 'negative' }}">
                        Rp {{ number_format($item->saldo, 0, ',', '.') }}
                    </td>
                    <td class="text-center">{{ $item->is_active ? 'Aktif' : 'Non-Aktif' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Tidak ada data</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="font-size: 9px; color: #666; margin-top: 20px;">
        Dicetak oleh: {{ Auth::user()->name }} ({{ ucfirst(Auth::user()->role) }})
    </div>
</body>

</html>