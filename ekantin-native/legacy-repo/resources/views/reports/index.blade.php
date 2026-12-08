<x-app-layout>
    <style>
        .report-menu {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            padding: 0;
            max-width: 100%;
        }

        .report-item {
            background: white;
            padding: 14px 12px;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: #212529;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s;
            max-width: 100%;
        }

        .report-item:active {
            transform: scale(0.95);
        }

        .report-item i {
            font-size: 1.8rem;
            margin-bottom: 8px;
            display: block;
        }

        .report-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #212529;
            line-height: 1.2;
        }

        .report-desc {
            font-size: 0.65rem;
            color: #6c757d;
            margin-top: 3px;
        }
    </style>

    <div class="container-fluid" style="padding: 0; max-width: 100%; overflow-x: hidden;">
        <div class="report-menu">
            <a href="{{ route('reports.daily') }}" class="report-item">
                <i class="bi bi-calendar-day-fill" style="color: #0d6efd;"></i>
                <div class="report-label">Laporan Harian</div>
                <div class="report-desc">Transaksi per hari</div>
            </a>

            <a href="{{ route('reports.monthly') }}" class="report-item">
                <i class="bi bi-calendar-month-fill" style="color: #6f42c1;"></i>
                <div class="report-label">Laporan Bulanan</div>
                <div class="report-desc">Transaksi per bulan</div>
            </a>

            <a href="{{ route('reports.per-santri') }}" class="report-item">
                <i class="bi bi-person-badge-fill" style="color: #198754;"></i>
                <div class="report-label">Per Santri</div>
                <div class="report-desc">Detail per santri</div>
            </a>

            <a href="{{ route('reports.saldo') }}" class="report-item">
                <i class="bi bi-wallet2" style="color: #0dcaf0;"></i>
                <div class="report-label">Saldo Santri</div>
                <div class="report-desc">Saldo semua santri</div>
            </a>

            <a href="{{ route('transactions.withdrawal.form') }}" class="report-item">
                <i class="bi bi-cash-coin" style="color: #d63384;"></i>
                <div class="report-label">Tarik Saldo</div>
                <div class="report-desc">Penarikan tunai santri</div>
            </a>

            @if(Auth::user()->role !== 'kasir')
                <a href="{{ route('reports.debt') }}" class="report-item">
                    <i class="bi bi-exclamation-triangle-fill" style="color: #dc3545;"></i>
                    <div class="report-label">Laporan Hutang</div>
                    <div class="report-desc">Daftar hutang santri</div>
                </a>

                <a href="{{ route('reports.financial') }}" class="report-item">
                    <i class="bi bi-graph-up-arrow" style="color: #20c997;"></i>
                    <div class="report-label">Laporan Keuangan</div>
                    <div class="report-desc">Summary finansial</div>
                </a>

                <a href="{{ route('transactions.history') }}" class="report-item">
                    <i class="bi bi-clock-history" style="color: #fd7e14;"></i>
                    <div class="report-label">History Transaksi</div>
                    <div class="report-desc">Kelola transaksi</div>
                </a>
            @endif
        </div>
    </div>
</x-app-layout>