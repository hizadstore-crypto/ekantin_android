<x-app-layout>
    <x-slot name="header">Ubah Batas Hutang - {{ $santri->nama }}</x-slot>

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
                                <p><strong>Status:</strong>
                                    <span class="badge
                                        @if($santri->status_hutang == 'diizinkan') bg-success
                                        @elseif($santri->status_hutang == 'diblokir') bg-danger
                                        @else bg-warning text-dark
                                        @endif">
                                        {{ ucfirst(str_replace('_', ' ', $santri->status_hutang)) }}
                                    </span>
                                </p>
                                <p><strong>Batas Hutang Saat Ini:</strong>
                                    <span class="fw-bold text-primary">
                                        Rp {{ number_format($santri->batas_hutang, 0, ',', '.') }}
                                    </span>
                                </p>
                                <p><strong>Saldo Saat Ini:</strong>
                                    <span class="fw-bold {{ $santri->saldo >= 0 ? 'text-success' : 'text-danger' }}">
                                        Rp {{ number_format($santri->saldo, 0, ',', '.') }}
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Change Limit Form -->
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5>Form Ubah Batas Hutang</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('approval.change-limit', $santri) }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label for="batas_hutang" class="form-label">Batas Hutang Baru <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('batas_hutang') is-invalid @enderror"
                                           id="batas_hutang" name="batas_hutang"
                                           value="{{ old('batas_hutang', $santri->batas_hutang) }}"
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
                                <label for="keterangan" class="form-label">Keterangan <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('keterangan') is-invalid @enderror"
                                          id="keterangan" name="keterangan" rows="3"
                                          placeholder="Alasan perubahan batas hutang..." required>{{ old('keterangan') }}</textarea>
                                @error('keterangan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">Wajib diisi untuk dokumentasi perubahan</small>
                            </div>

                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i>
                                Perubahan batas hutang akan dicatat dalam histori approval dan dapat dilihat oleh pengurus.
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('approval.index') }}" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-warning btn-lg">
                                    <i class="bi bi-pencil-square"></i> Ubah Batas Hutang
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
