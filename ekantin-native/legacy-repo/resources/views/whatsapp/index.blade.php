<x-app-layout>
    <x-slot name="header">Notifikasi WhatsApp</x-slot>

    <div class="row">
        <div class="col-12">
            <!-- Filter & Search -->
            <div class="card mb-4 shadow-sm border-0">
                <div class="card-body">
                    <form action="{{ route('whatsapp.index') }}" method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small text-muted text-uppercase fw-bold">Cari Santri</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                                <input type="text" name="search" class="form-control border-start-0 ps-0"
                                    placeholder="Nama atau Nomor Induk..." value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small text-muted text-uppercase fw-bold">Status WA</label>
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Belum
                                    Terkirim</option>
                                <option value="sent" {{ request('status') == 'sent' ? 'selected' : '' }}>Sudah Terkirim
                                </option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-filter me-1"></i> Filter
                            </button>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <a href="{{ route('whatsapp.index') }}" class="btn btn-light w-100">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Transaction List -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-whatsapp text-success me-2"></i>Daftar Transaksi</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4">Waktu</th>
                                    <th>Santri</th>
                                    <th>Transaksi</th>
                                    <th>Total</th>
                                    <th>Status WA</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($transactions as $trx)
                                                            <tr>
                                                                <td class="ps-4">
                                                                    <div class="fw-bold text-dark">{{ $trx->transaction_date->format('d/m/Y') }}
                                                                    </div>
                                                                    <div class="small text-muted">{{ $trx->transaction_date->format('H:i') }}</div>
                                                                </td>
                                                                <td>
                                                                    <div class="fw-bold">{{ $trx->santri->nama }}</div>
                                                                    <div class="small text-muted">{{ $trx->santri->nomor_induk }}</div>
                                                                    @if($trx->santri->no_hp_orang_tua)
                                                                        <div class="small text-success"><i class="bi bi-telephone"></i>
                                                                            {{ $trx->santri->no_hp_orang_tua }}</div>
                                                                    @else
                                                                        <div class="small text-danger"><i class="bi bi-exclamation-triangle"></i> No HP
                                                                            tidak ada</div>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <span class="badge {{ 
                                                                            $trx->transaction_type == 'deposit_masuk' ? 'bg-success' :
                                    ($trx->transaction_type == 'pembayaran_hutang' ? 'bg-info' : 'bg-warning text-dark') 
                                                                        }} rounded-pill">
                                                                        {{ str_replace('_', ' ', strtoupper($trx->transaction_type)) }}
                                                                    </span>
                                                                    <div class="small mt-1 text-muted">{{ $trx->transaction_code }}</div>
                                                                </td>
                                                                <td class="fw-bold">
                                                                    Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                                                                </td>
                                                                <td>
                                                                    @if($trx->wa_sent_at)
                                                                        <span class="text-success fw-bold">
                                                                            <i class="bi bi-check-all me-1"></i> Terkirim
                                                                        </span>
                                                                        <div class="small text-muted">{{ $trx->wa_sent_at->format('d/m/Y H:i') }}</div>
                                                                    @else
                                                                        <span class="text-muted">
                                                                            <i class="bi bi-clock me-1"></i> Belum Dikirim
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td class="text-end pe-4">
                                                                    <form action="{{ route('whatsapp.send', $trx) }}" method="POST"
                                                                        class="d-inline">
                                                                        @csrf
                                                                        <button type="submit"
                                                                            class="btn btn-sm {{ $trx->wa_sent_at ? 'btn-outline-success' : 'btn-success' }} rounded-pill px-3"
                                                                            {{ !$trx->santri->no_hp_orang_tua ? 'disabled' : '' }}>
                                                                            <i class="bi bi-send-fill me-1"></i>
                                                                            {{ $trx->wa_sent_at ? 'Kirim Ulang' : 'Kirim WA' }}
                                                                        </button>
                                                                    </form>
                                                                </td>
                                                            </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <div class="text-muted mb-2"><i class="bi bi-inbox fs-1"></i></div>
                                            <p class="mb-0">Tidak ada transaksi ditemukan</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-3">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .table> :not(caption)>*>* {
                padding: 1rem 0.5rem;
            }

            .badge {
                font-weight: 600;
                letter-spacing: 0.3px;
            }
        </style>
    @endpush
</x-app-layout>