<x-app-layout>
    <x-slot name="header">Pengaturan Umum</x-slot>

    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8">

                {{-- Messages --}}
                {{-- Main Settings Form --}}
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-gear"></i> Pengaturan Sistem</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            {{-- Informasi Aplikasi --}}
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">Informasi Aplikasi</h6>
                                <div class="mb-3">
                                    <label for="app_name" class="form-label">Nama Aplikasi <span
                                            class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('app_name') is-invalid @enderror"
                                        id="app_name" name="app_name"
                                        value="{{ old('app_name', $settings['app_name'] ?? 'Sistem Kantin Pesantren') }}"
                                        required>
                                    @error('app_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            {{-- Informasi Pesantren --}}
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">Informasi Pesantren</h6>

                                <div class="mb-3">
                                    <label for="pesantren_name" class="form-label">Nama Pesantren <span
                                            class="text-danger">*</span></label>
                                    <input type="text"
                                        class="form-control @error('pesantren_name') is-invalid @enderror"
                                        id="pesantren_name" name="pesantren_name"
                                        value="{{ old('pesantren_name', $settings['pesantren_name'] ?? '') }}" required>
                                    @error('pesantren_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="pesantren_address" class="form-label">Alamat Pesantren</label>
                                    <textarea class="form-control @error('pesantren_address') is-invalid @enderror"
                                        id="pesantren_address" name="pesantren_address"
                                        rows="3">{{ old('pesantren_address', $settings['pesantren_address'] ?? '') }}</textarea>
                                    @error('pesantren_address')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="kota" class="form-label">Kota/Kabupaten</label>
                                    <input type="text" class="form-control @error('kota') is-invalid @enderror"
                                        id="kota" name="kota" value="{{ old('kota', $settings['kota'] ?? 'Jekulo') }}"
                                        placeholder="Contoh: Jekulo, Kudus">
                                    <div class="form-text">Kota/kabupaten ini akan muncul di laporan PDF</div>
                                    @error('kota')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="pesantren_phone" class="form-label">Nomor Telepon</label>
                                        <input type="text"
                                            class="form-control @error('pesantren_phone') is-invalid @enderror"
                                            id="pesantren_phone" name="pesantren_phone"
                                            value="{{ old('pesantren_phone', $settings['pesantren_phone'] ?? '') }}">
                                        @error('pesantren_phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="pesantren_email" class="form-label">Email</label>
                                        <input type="email"
                                            class="form-control @error('pesantren_email') is-invalid @enderror"
                                            id="pesantren_email" name="pesantren_email"
                                            value="{{ old('pesantren_email', $settings['pesantren_email'] ?? '') }}">
                                        @error('pesantren_email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- WhatsApp (link ke halaman WA) --}}
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">Konfigurasi WhatsApp</h6>
                                <div class="alert alert-light border d-flex align-items-center gap-3">
                                    <i class="bi bi-whatsapp text-success fs-3"></i>
                                    <div>
                                        <div class="fw-semibold">Pengaturan WhatsApp dikelola terpisah</div>
                                        <div class="small text-muted">Status WhatsApp saat ini:
                                            @if(($settings['whatsapp_status'] ?? 'inactive') === 'active')
                                                <span class="badge bg-success">Aktif</span>
                                            @else
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('settings.whatsapp.index') }}" class="btn btn-outline-success btn-sm ms-auto">
                                        <i class="bi bi-gear"></i> Atur WA
                                    </a>
                                </div>
                            </div>

                            {{-- Logo & Branding --}}
                            <div class="mb-4">
                                <h6 class="text-primary border-bottom pb-2">Logo & Branding</h6>

                                @if(isset($settings['logo']) && $settings['logo'] !== '')
                                    <div class="mb-2">
                                        <img src="{{ asset('storage/' . $settings['logo']) }}?v={{ time() }}"
                                            alt="Logo" class="img-thumbnail" style="max-height: 150px;">
                                    </div>
                                @endif

                                <div class="mb-3">
                                    <label for="logo" class="form-label">Logo Pesantren</label>
                                    <input type="file" class="form-control @error('logo') is-invalid @enderror"
                                        name="logo" id="logo" accept="image/jpeg,image/png,image/jpg">
                                    <div class="form-text">Format: JPG, JPEG, PNG (maksimal 2MB). Kosongkan jika tidak
                                        ingin mengubah logo.</div>
                                    @error('logo')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="footer_text" class="form-label">Teks Footer (untuk cetak)</label>
                                    <textarea class="form-control @error('footer_text') is-invalid @enderror"
                                        id="footer_text" name="footer_text"
                                        rows="2">{{ old('footer_text', $settings['footer_text'] ?? '') }}</textarea>
                                    <div class="form-text">Teks ini akan muncul di bagian bawah laporan PDF</div>
                                    @error('footer_text')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Simpan Pengaturan
                                </button>
                            </div>
                        </form>

                        {{-- Hapus Logo (standalone form, outside main form) --}}
                        @if(isset($settings['logo']) && $settings['logo'] !== '')
                            <form action="{{ route('settings.delete-logo') }}" method="POST" class="mt-3">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Yakin ingin menghapus logo?')">
                                    <i class="bi bi-trash"></i> Hapus Logo
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="text-muted">
                            <i class="bi bi-info-circle"></i> Informasi
                        </h6>
                        <ul class="mb-0">
                            <li>Pengaturan ini akan diterapkan di seluruh sistem</li>
                            <li>Logo akan ditampilkan di header laporan PDF</li>
                            <li>Perubahan akan langsung terlihat setelah disimpan</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>