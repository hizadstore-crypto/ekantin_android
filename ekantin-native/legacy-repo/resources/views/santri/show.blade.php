<x-app-layout>
    <x-slot name="header">Detail Santri: {{ $santri->nama }}</x-slot>

    <div class="container-fluid">
        <div class="row g-3">
            <!-- Informasi Santri -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>Informasi Santri</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <td class="fw-bold">Nomor Induk</td>
                                <td>{{ $santri->nomor_induk }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Nama</td>
                                <td>{{ $santri->nama }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Kelas/Kamar</td>
                                <td>{{ $santri->kelas_kamar }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Orang Tua</td>
                                <td>{{ $santri->nama_orang_tua }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">No HP</td>
                                <td>{{ $santri->no_hp_orang_tua }}</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Status</td>
                                <td>
                                    <span class="badge {{ $santri->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $santri->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Saldo Info -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5>Informasi Saldo</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <h2 class="mb-0 {{ $saldoInfo['color'] == 'danger' ? 'text-danger' : 'text-success' }}">
                                {{ $saldoInfo['formatted'] }}
                            </h2>
                            <small class="text-muted">{{ ucfirst($saldoInfo['type']) }}</small>
                        </div>

                        <table class="table table-sm">
                            <tr>
                                <td>Status Hutang</td>
                                <td>
                                    @if($santri->status_hutang == 'diizinkan')
                                        <span class="badge bg-success">Diizinkan</span>
                                    @elseif($santri->status_hutang == 'diblokir')
                                        <span class="badge bg-danger">Diblokir</span>
                                    @else
                                        <span class="badge bg-warning">Belum Diizinkan</span>
                                    @endif
                                </td>
                            </tr>
                            @if($santri->status_hutang == 'diizinkan')
                                <tr>
                                    <td>Batas Hutang</td>
                                    <td>Rp {{ number_format($santri->batas_hutang, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Sisa Limit</td>
                                    <td>Rp {{ number_format($saldoInfo['sisa_limit'], 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            @if($santri->approved_by)
                                <tr>
                                    <td>Disetujui Oleh</td>
                                    <td>{{ $santri->approvedBy->name }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            <!-- Riwayat Transaksi -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5>Riwayat Transaksi Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Tipe</th>
                                        <th>Total</th>
                                        <th>Saldo Sebelum</th>
                                        <th>Saldo Sesudah</th>
                                        <th>Kasir</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($santri->transactions as $trx)
                                        <tr>
                                            <td>{{ $trx->transaction_code }}</td>
                                            <td><span class="badge bg-info">{{ str_replace('_', ' ', $trx->transaction_type) }}</span></td>
                                            <td>Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</td>
                                            <td class="{{ $trx->saldo_sebelum < 0 ? 'text-danger' : 'text-success' }}">
                                                Rp {{ number_format($trx->saldo_sebelum, 0, ',', '.') }}
                                            </td>
                                            <td class="{{ $trx->saldo_sesudah < 0 ? 'text-danger' : 'text-success' }}">
                                                Rp {{ number_format($trx->saldo_sesudah, 0, ',', '.') }}
                                            </td>
                                            <td>{{ $trx->kasir->name }}</td>
                                            <td>{{ $trx->transaction_date->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">Belum ada transaksi</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-3">
            <a href="{{ route('santri.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
                <a href="{{ route('santri.edit', $santri) }}" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Edit
                </a>
            @endif
        </div>
    </div>
</x-app-layout>
