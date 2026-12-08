<x-app-layout>
    <x-slot name="header">Tambah Santri</x-slot>

    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5>Form Tambah Santri</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('santri.store') }}" method="POST">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label">Nomor Induk <span class="text-danger">*</span></label>
                                <input type="text" name="nomor_induk" class="form-control @error('nomor_induk') is-invalid @enderror" value="{{ old('nomor_induk') }}" required>
                                @error('nomor_induk')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama') }}" required>
                                @error('nama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Kelas/Kamar <span class="text-danger">*</span></label>
                                <input type="text" name="kelas_kamar" class="form-control @error('kelas_kamar') is-invalid @enderror" value="{{ old('kelas_kamar') }}" required>
                                @error('kelas_kamar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Nama Orang Tua/Wali <span class="text-danger">*</span></label>
                                <input type="text" name="nama_orang_tua" class="form-control @error('nama_orang_tua') is-invalid @enderror" value="{{ old('nama_orang_tua') }}" required>
                                @error('nama_orang_tua')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">No HP Orang Tua/Wali <span class="text-danger">*</span></label>
                                <input type="text" name="no_hp_orang_tua" class="form-control @error('no_hp_orang_tua') is-invalid @enderror" value="{{ old('no_hp_orang_tua') }}" required>
                                @error('no_hp_orang_tua')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Saldo Awal</label>
                                <input type="number" name="saldo" class="form-control @error('saldo') is-invalid @enderror" value="{{ old('saldo', 0) }}">
                                <small class="text-muted">Kosongkan atau isi 0 jika tidak ada saldo awal</small>
                                @error('saldo')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Simpan
                                </button>
                                <a href="{{ route('santri.index') }}" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Batal
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
