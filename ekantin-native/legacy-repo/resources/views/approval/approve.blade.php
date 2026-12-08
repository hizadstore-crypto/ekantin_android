<x-app-layout>
    <x-slot name="header">Setujui Santri - {{ $santri->nama }}</x-slot>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- Santri Info -->
                <div class="card mb-3">
                    <div class="card-header bg-info text-white">
                        <h5>Informasi Santri</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Nama:</strong> {{ $santri->nama }}</p>
                                <p><strong>No. Induk:</strong> {{ $santri->nomor_induk }}</p>
                                <p><strong>Kelas/Kamar:</strong> {{ $santri->kelas_kamar }}</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Orang Tua:</strong> {{ $santri->nama_orang_tua }}</p>
                                <p><strong>No. HP:</strong> {{ $santri->no_hp_orang_tua }}</p>
                                <p><strong>Saldo Saat Ini:</strong>
                                    <span class="fw-bold {{ $santri->saldo >= 0 ? 'text-success' : 'text-danger' }}">
                                        Rp {{ number_format($santri->saldo, 0, ',', '.') }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Approval Form -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5>Form Persetujuan</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('approval.approve', $santri) }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label for="batas_hutang" class="form-label">Batas Hutang <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('batas_hutang') is-invalid @enderror"
                                           id="batas_hutang" name="batas_hutang"
                                           value="{{ old('batas_hutang', $santri->batas_hutang ?? 50000) }}"
                                           min="0" required autofocus>
                                </div>
                                @error('batas_hutang')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Masukkan 0 jika santri tidak diperbolehkan berhutang</small>
                            </div>

                            <!-- Quick Limit Buttons -->
                            <div class="mb-3">
                                <label class="form-label">Limit Cepat</label>
                                <div class="btn-group d-flex flex-wrap" role="group">
                                    <button type="button" class="btn btn-outline-secondary" onclick="setLimit(0)">Tanpa Hutang</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="setLimit(25000)">25rb</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="setLimit(50000)">50rb</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="setLimit(75000)">75rb</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="setLimit(100000)">100rb</button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="setLimit(150000)">150rb</button>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                                <textarea class="form-control @error('keterangan') is-invalid @enderror"
                                          id="keterangan" name="keterangan" rows="3"
                                          placeholder="Catatan persetujuan...">{{ old('keterangan') }}</textarea>
                                @error('keterangan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                Dengan menyetujui, santri akan dapat melakukan transaksi di kantin dengan batas hutang yang telah ditentukan.
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('approval.index') }}" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="bi bi-check-circle"></i> Setujui Santri
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function setLimit(amount) {
            document.getElementById('batas_hutang').value = amount;
        }
    </script>
    @endpush
</x-app-layout>
