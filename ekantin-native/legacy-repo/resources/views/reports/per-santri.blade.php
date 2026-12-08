<x-app-layout>
    <x-slot name="header">Laporan Per Santri</x-slot>

    <div class="container-fluid">
        <!-- Santri Selection -->
        <div class="card mb-3 no-print">
            <div class="card-body">
                <form action="{{ route('reports.per-santri') }}" method="GET" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Cari Santri</label>
                        <input type="text" name="search" class="form-control"
                            placeholder="Ketik nama atau nomor induk santri..." value="{{ request('search') }}"
                            required>
                        <input type="hidden" name="santri_id" id="santri_id" value="{{ request('santri_id') }}">
                        <div id="search-results" class="list-group mt-1"
                            style="position: absolute; z-index: 1000; max-height: 300px; overflow-y: auto; display: none;">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Dari Tanggal</label>
                        <input type="date" name="start_date" class="form-control"
                            value="{{ request('start_date', date('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sampai Tanggal</label>
                        <input type="date" name="end_date" class="form-control"
                            value="{{ request('end_date', date('Y-m-d')) }}">
                    </div>
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Tampilkan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if(isset($santri))
            <!-- Print Button -->
            <div class="text-end mb-3 no-print">
                <a href="{{ route('reports.per-santri.pdf', ['santri_id' => $santri->id, 'start_date' => request('start_date'), 'end_date' => request('end_date')]) }}"
                    class="btn btn-success btn-lg" target="_blank">
                    <i class="bi bi-file-pdf"></i> Cetak PDF
                </a>
            </div>

            <!-- Print Area Start -->
            <div id="print-area">
                <!-- Print Header (only visible on print) -->
                <div class="print-header" style="display: none;">
                    <!-- KOP PESANTREN -->
                    <table style="width: 100%; margin-bottom: 15px;">
                        <tr>
                            <td style="width: 80px; vertical-align: top;">
                                <div
                                    style="width: 70px; height: 70px; border: 2px solid #000; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 13px; text-align: center; background: #f0f0f0;">
                                    LOGO<br>PESANTREN
                                </div>
                            </td>
                            <td style="vertical-align: top; padding-left: 15px;">
                                <h2 style="margin: 0; font-size: 16px; font-weight: bold; color: #000;">PONDOK PESANTREN
                                    AL-HIKMAH</h2>
                                <p style="margin: 2px 0; font-size: 13px; line-height: 1.4;">
                                    Jl. Pesantren No. 123, Yogyakarta 55000<br>
                                    Telp: (0274) 123456 | Email: info@alhikmah.sch.id
                                </p>
                            </td>
                            <td style="width: 200px; text-align: right; vertical-align: top; font-size: 13px;">
                                <strong>LAPORAN TRANSAKSI</strong><br>
                                Periode:
                                @if(request('start_date') && request('end_date'))
                                    {{ \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') }} s.d
                                    {{ \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') }}
                                @elseif(request('start_date'))
                                    Mulai {{ \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') }}
                                @elseif(request('end_date'))
                                    Sampai {{ \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') }}
                                @else
                                    Semua Waktu
                                @endif
                                <br>
                                Dicetak: {{ now()->format('d/m/Y H:i') }}
                            </td>
                        </tr>
                    </table>
                    <div style="border-bottom: 3px solid #000; margin-bottom: 10px;"></div>
                </div>

                <!-- Santri Info -->
                <div class="card mb-3" style="border: 1px solid #000;">
                    <div class="card-body" style="padding: 10px;">
                        <table style="width: 100%; font-size: 14px; line-height: 1.6;">
                            <tr>
                                <td style="width: 15%;"><strong>NAMA</strong></td>
                                <td style="width: 35%;">: {{ $santri->nama }}</td>
                                <td style="width: 15%;"><strong>SALDO</strong></td>
                                <td style="width: 35%;">: <strong
                                        class="{{ $santri->saldo >= 0 ? 'text-success' : 'text-danger' }}">Rp
                                        {{ number_format($santri->saldo, 0, ',', '.') }}</strong></td>
                            </tr>
                            <tr>
                                <td><strong>NO. INDUK</strong></td>
                                <td>: {{ $santri->nomor_induk }}</td>
                                <td><strong>BATAS HUTANG</strong></td>
                                <td>: Rp {{ number_format($santri->batas_hutang, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td><strong>KELAS/KAMAR</strong></td>
                                <td>: {{ $santri->kelas_kamar }}</td>
                                <td><strong>ORANG TUA</strong></td>
                                <td>: {{ $santri->nama_orang_tua }} ({{ $santri->no_hp_orang_tua }})</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Rekap Transaksi -->
                <div style="background: #e3f2fd; border: 1px solid #2196F3; padding: 8px; margin-bottom: 10px;">
                    <table style="width: 100%; font-size: 14px;">
                        <tr>
                            <td style="text-align: center; padding: 5px;">
                                <strong>TOTAL TRANSAKSI</strong><br>
                                <span
                                    style="font-size: 16px; font-weight: bold;">{{ $summary['total_transactions'] ?? 0 }}</span>
                            </td>
                            <td style="text-align: center; padding: 5px; border-left: 1px solid #2196F3;">
                                <strong>TOTAL DEPOSIT</strong><br>
                                <span style="font-size: 14px; color: #2e7d32;">Rp
                                    {{ number_format($summary['total_deposit'] ?? 0, 0, ',', '.') }}</span>
                            </td>
                            <td style="text-align: center; padding: 5px; border-left: 1px solid #2196F3;">
                                <strong>TOTAL PEMBELIAN</strong><br>
                                <span style="font-size: 14px; color: #c62828;">Rp
                                    {{ number_format($summary['total_purchase'] ?? 0, 0, ',', '.') }}</span>
                            </td>
                            <td style="text-align: center; padding: 5px; border-left: 1px solid #2196F3;">
                                <strong>HUTANG TERBAYAR</strong><br>
                                <span style="font-size: 14px; color: #1565c0;">Rp
                                    {{ number_format($summary['total_payment'] ?? 0, 0, ',', '.') }}</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Transaction History -->
                <div style="border: 1px solid #000;">
                    <div style="background: #2196F3; color: white; padding: 6px 10px; font-weight: bold; font-size: 13px;">
                        RIWAYAT TRANSAKSI
                    </div>
                    <div style="overflow-x: auto; max-height: 600px; overflow-y: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 13px;" id="transactions-table">
                            <thead style="background: #1976D2; color: white; position: sticky; top: 0; z-index: 10;">
                                <tr>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: center; width: 40px;">NO</th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: center; width: 100px;">TANGGAL
                                    </th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: center; width: 80px;">KODE</th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: left; width: 150px;">KETERANGAN
                                    </th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: left;">DETAIL PRODUK
                                    </th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: center; width: 80px;">JENIS</th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: right; width: 110px;">DEBIT</th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: right; width: 110px;">KREDIT</th>
                                    <th style="padding: 6px 4px; border: 1px solid #0D47A1; text-align: right; width: 120px;">SALDO</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $runningBalance = $startingBalance;
                                @endphp

                                <tr style="background: #fff9c4; border: 2px solid #f57f17;">
                                    <td colspan="6" style="padding: 6px 8px; border: 1px solid #f57f17; font-weight: bold;">
                                        <i class="bi bi-info-circle"></i> SALDO PINDAHAN / AWAL
                                    </td>
                                    <td colspan="3"
                                        style="padding: 6px 8px; border: 1px solid #f57f17; text-align: right; font-weight: bold; font-size: 14px; color: #f57f17;">
                                        Rp {{ number_format($startingBalance, 0, ',', '.') }}
                                    </td>
                                </tr>

                                @forelse($transactions as $index => $transaction)
                                    <tr style="{{ $index % 2 == 0 ? 'background: #f5f5f5;' : 'background: white;' }}">
                                        <td style="padding: 5px 4px; border: 1px solid #ddd; text-align: center;">
                                            {{ $index + 1 }}</td>
                                        <td style="padding: 5px 4px; border: 1px solid #ddd; text-align: center;">
                                            {{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d/m/Y') }}</td>
                                        <td
                                            style="padding: 5px 4px; border: 1px solid #ddd; text-align: center; font-family: monospace;">
                                            {{ $transaction->id }}</td>
                                        <td style="padding: 5px 4px; border: 1px solid #ddd;">
                                            {{ $transaction->keterangan ?? '-' }}
                                        </td>
                                        <td style="padding: 5px 4px; border: 1px solid #ddd; font-size: 14px;">
                                            @if($transaction->details && $transaction->details->count() > 0)
                                                @foreach($transaction->details as $detail)
                                                    <div style="margin-bottom: 2px;">
                                                        •
                                                        {{ $detail->product->nama_produk ?? $detail->nama_produk ?? 'Produk Dihapus' }}
                                                        ({{ $detail->quantity }}x @ Rp {{ number_format($detail->harga, 0, ',', '.') }})
                                                    </div>
                                                @endforeach
                                            @else
                                                <span style="color: #999;">-</span>
                                            @endif
                                        </td>
                                        <td style="padding: 5px 4px; border: 1px solid #ddd; text-align: center;">
                                            {{ $transaction->payment_method ? strtoupper($transaction->payment_method) : '-' }}
                                        </td>
                                        <td
                                            style="padding: 5px 4px; border: 1px solid #ddd; text-align: right; {{ in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']) ? 'font-weight: bold; color: #2e7d32;' : '' }}">
                                            @if(in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']))
                                                {{ number_format(abs($transaction->total_amount), 2, ',', '.') }}
                                            @else

                                            @endif
                                        </td>
                                        <td
                                            style="padding: 5px 4px; border: 1px solid #ddd; text-align: right; {{ !in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']) ? 'font-weight: bold; color: #c62828;' : '' }}">
                                            @if(!in_array($transaction->transaction_type, ['deposit_masuk', 'pembayaran_hutang']))
                                                {{ number_format(abs($transaction->total_amount), 2, ',', '.') }}
                                            @else

                                            @endif
                                        </td>
                                        <td
                                            style="padding: 5px 4px; border: 1px solid #ddd; text-align: right; font-weight: bold; {{ $transaction->saldo_sesudah >= 0 ? 'color: #2e7d32;' : 'color: #c62828;' }}">
                                            {{ number_format($transaction->saldo_sesudah, 2, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" style="padding: 20px; text-align: center; color: #666;">Tidak ada
                                            transaksi</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if(count($transactions ?? []) > 0)
                                            <tfoot style="background: #e3f2fd; font-weight: bold;">
                                                <tr>
                                                    <td colspan="6" style="padding: 6px 8px; border: 1px solid #2196F3; text-align: right;">
                                                        TOTAL:</td>
                                                    <td
                                                        style="padding: 6px 8px; border: 1px solid #2196F3; text-align: right; color: #2e7d32;">
                                                        {{ number_format($transactions->where('keterangan', '!=', 'Saldo Awal Santri')->whereIn('transaction_type', ['deposit_masuk', 'pembayaran_hutang'])->sum(function ($t) {
                                return abs($t->total_amount); }), 2, ',', '.') }}
                                                    </td>
                                                    <td
                                                        style="padding: 6px 8px; border: 1px solid #2196F3; text-align: right; color: #c62828;">
                                                        {{ number_format($transactions->where('keterangan', '!=', 'Saldo Awal Santri')->whereNotIn('transaction_type', ['deposit_masuk', 'pembayaran_hutang'])->sum(function ($t) {
                                return abs($t->total_amount); }), 2, ',', '.') }}
                                                    </td>
                                                    <td
                                                        style="padding: 6px 8px; border: 1px solid #2196F3; text-align: right; {{ $santri->saldo >= 0 ? 'color: #2e7d32;' : 'color: #c62828;' }}">
                                                        {{ number_format($santri->saldo, 2, ',', '.') }}
                                                    </td>
                                                </tr>
                                            </tfoot>
                            @endif
                        </table>
                    </div>
                </div>

                <!-- Print Footer (only visible on print) -->
                <div class="print-footer" style="display: none; margin-top: 20px; font-size: 13px;">
                    <table style="width: 100%; border-top: 1px solid #ccc; padding-top: 10px;">
                        <tr>
                            <td style="width: 50%;">
                                <strong>Catatan:</strong><br>
                                <span style="font-size: 14px;">
                                    * Laporan ini dicetak secara otomatis<br>
                                    * Hubungi kantin untuk verifikasi
                                </span>
                            </td>
                            <td style="width: 50%; text-align: right; vertical-align: top;">
                                Yogyakarta, {{ now()->format('d F Y') }}<br>
                                <div
                                    style="margin-top: 50px; border-top: 1px solid #000; display: inline-block; padding-top: 3px; width: 150px;">
                                    Petugas Kantin
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            <!-- Print Area End -->
        @else
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Silakan pilih santri untuk melihat laporan detail.
            </div>
        @endif
    </div>

    @push('styles')
        <style>
            .bg-gradient {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            }

            @media print {

                /* Page setup */
                @page {
                    margin: 1cm;
                    size: A4 portrait;
                }

                body {
                    margin: 0;
                    background: white;
                    font-family: Arial, sans-serif;
                    color: #000;
                }

                /* Hide all body content first */
                body>* {
                    display: none !important;
                }

                /* Show only print area */
                #print-area {
                    display: block !important;
                    visibility: visible !important;
                    position: static !important;
                    width: 100% !important;
                }

                #print-area * {
                    visibility: visible !important;
                }

                /* Show print-only elements */
                #print-area .print-header,
                #print-area .print-footer {
                    display: block !important;
                }

                /* Hide no-print elements */
                .no-print {
                    display: none !important;
                }

                /* Header border */
                .print-header table {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* Info box biru */
                div[style*="background: #e3f2fd"] {
                    background: #e3f2fd !important;
                    border-color: #2196F3 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* Table header biru */
                #transactions-table thead {
                    background: #1976D2 !important;
                    color: white !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                #transactions-table thead th {
                    border-color: #0D47A1 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* Table title biru */
                div[style*="background: #2196F3"] {
                    background: #2196F3 !important;
                    color: white !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* Zebra stripes */
                #transactions-table tbody tr:nth-child(even) {
                    background: #f5f5f5 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                #transactions-table tbody tr:nth-child(odd) {
                    background: white !important;
                }

                /* Table footer biru muda */
                #transactions-table tfoot {
                    background: #e3f2fd !important;
                    border-color: #2196F3 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* Text colors */
                .text-success,
                [style*="color: #2e7d32"] {
                    color: #2e7d32 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                .text-danger,
                [style*="color: #c62828"] {
                    color: #c62828 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                [style*="color: #1565c0"] {
                    color: #1565c0 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* Logo box */
                div[style*="background: #f0f0f0"] {
                    background: #f0f0f0 !important;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* Force print all borders */
                table,
                th,
                td {
                    border-color: #000 !important;
                }

                /* Font size adjustments */
                * {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            $(document).ready(function () {
                let timeout = null;
                const searchInput = $('input[name="search"]');
                const searchResults = $('#search-results');
                const santriIdInput = $('#santri_id');

                searchInput.on('input', function () {
                    clearTimeout(timeout);
                    const query = $(this).val();

                    if (query.length < 2) {
                        searchResults.hide().empty();
                        return;
                    }

                    timeout = setTimeout(function () {
                        $.ajax({
                            url: '{{ route("reports.search-santri") }}',
                            method: 'GET',
                            data: { q: query },
                            success: function (data) {
                                searchResults.empty();

                                if (data.length === 0) {
                                    searchResults.append('<div class="list-group-item">Tidak ada hasil</div>');
                                } else {
                                    data.forEach(function (santri) {
                                        searchResults.append(
                                            '<a href="#" class="list-group-item list-group-item-action santri-item" data-id="' + santri.id + '" data-name="' + santri.nomor_induk + ' - ' + santri.nama + ' (' + santri.kelas_kamar + ')">' +
                                            santri.nomor_induk + ' - ' + santri.nama + ' (' + santri.kelas_kamar + ')' +
                                            '</a>'
                                        );
                                    });
                                }

                                searchResults.show();
                            }
                        });
                    }, 300);
                });

                $(document).on('click', '.santri-item', function (e) {
                    e.preventDefault();
                    const id = $(this).data('id');
                    const name = $(this).data('name');

                    santriIdInput.val(id);
                    searchInput.val(name);
                    searchResults.hide().empty();
                });

                $(document).on('click', function (e) {
                    if (!$(e.target).closest('.col-md-6').length) {
                        searchResults.hide();
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>