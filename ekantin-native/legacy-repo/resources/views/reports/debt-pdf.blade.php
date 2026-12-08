<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Hutang Santri</title>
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
            background: #ffebee;
            border: 2px solid #c62828;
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
            border-right: 1px solid #c62828;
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
            font-size: 15px;
            font-weight: bold;
            color: #c62828;
        }

        .section-title {
            font-size: 13px;
            font-weight: bold;
            margin: 15px 0 8px 0;
            color: #c62828;
            border-bottom: 2px solid #ef5350;
            padding-bottom: 3px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        table.data-table th {
            background: #c62828;
            color: white;
            padding: 6px 8px;
            text-align: left;
            font-size: 12px;
            font-weight: bold;
            border: 1px solid #b71c1c;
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

        .text-danger {
            color: #c62828;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .badge-danger {
            background: #f44336;
            color: white;
        }

        .badge-warning {
            background: #ff9800;
            color: white;
        }

        .badge-info {
            background: #2196F3;
            color: white;
        }

        .alert-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 3px;
            padding: 8px;
            margin: 10px 0;
            font-size: 12px;
        }

        .alert-box strong {
            color: #856404;
        }

        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 11px;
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
                    <strong>LAPORAN HUTANG SANTRI</strong><br>
                    Dicetak: {{ now()->format('d/m/Y H:i') }}
                    @if(request('kelas'))
                        <br>Kelas: {{ request('kelas') }}
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Summary Box -->
    <div class="summary-box">
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Santri Berhutang</div>
                <div class="value">{{ $summary['total_santri'] ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Hutang</div>
                <div class="value">Rp {{ number_format($summary['total_hutang'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Rata-rata Hutang</div>
                <div class="value">Rp {{ number_format($summary['avg_hutang'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Mendekati Limit</div>
                <div class="value">{{ $summary['approaching_limit'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    @if(($summary['approaching_limit'] ?? 0) > 0)
        <div class="alert-box">
            <strong>⚠ PERHATIAN:</strong> Ada {{ $summary['approaching_limit'] }} santri yang hutangnya mendekati atau
            melebihi batas (≥80% dari limit hutang)
        </div>
    @endif

    <!-- Debt List -->
    <div class="section-title">DAFTAR SANTRI BERHUTANG</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 12%;">No. Induk</th>
                <th style="width: 30%;">Nama Santri</th>
                <th style="width: 18%;">Kelas/Kamar</th>
                <th style="width: 20%;" class="text-right">Total Hutang</th>
                <th style="width: 8%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($santri_hutang ?? [] as $index => $santri)
                @php
                    $hutang = abs($santri->saldo);
                    $percentage = $santri->batas_hutang > 0 ? ($hutang / $santri->batas_hutang * 100) : 0;
                    $badgeClass = 'badge-info';
                    $status = 'AMAN';
                    if ($percentage >= 80) {
                        $badgeClass = 'badge-danger';
                        $status = 'KRITIS';
                    } elseif ($percentage >= 50) {
                        $badgeClass = 'badge-warning';
                        $status = 'PERHATIAN';
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $santri->nomor_induk }}</td>
                    <td>
                        <strong>{{ $santri->nama }}</strong><br>
                        <span style="font-size: 7px; color: #777;">{{ $santri->nama_orang_tua }}</span>
                    </td>
                    <td>{{ $santri->kelas_kamar }}</td>
                    <td class="text-right fw-bold text-danger">Rp {{ number_format($hutang, 0, ',', '.') }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #4caf50; padding: 15px;">
                        ✓ Tidak ada santri yang berhutang
                    </td>
                </tr>
            @endforelse
        </tbody>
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