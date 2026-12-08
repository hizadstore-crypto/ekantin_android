<x-app-layout>
    <x-slot name="header">Pengaturan WhatsApp</x-slot>

    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-6">

                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-whatsapp"></i> Konfigurasi WhatsApp (Fonnte)</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('settings.whatsapp.update') }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="whatsapp_status" class="form-label fw-semibold">Status WhatsApp</label>
                                <select class="form-select @error('whatsapp_status') is-invalid @enderror"
                                    id="whatsapp_status" name="whatsapp_status">
                                    <option value="inactive" {{ old('whatsapp_status', $settings['whatsapp_status'] ?? 'inactive') === 'inactive' ? 'selected' : '' }}>
                                        🔴 Nonaktif
                                    </option>
                                    <option value="active" {{ old('whatsapp_status', $settings['whatsapp_status'] ?? 'inactive') === 'active' ? 'selected' : '' }}>
                                        🟢 Aktif
                                    </option>
                                </select>
                                <div class="form-text">Aktifkan untuk mengizinkan pengiriman notifikasi WhatsApp ke orang tua.</div>
                                @error('whatsapp_status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="whatsapp_token" class="form-label fw-semibold">Fonnte API Token</label>
                                <input type="text"
                                    class="form-control @error('whatsapp_token') is-invalid @enderror"
                                    id="whatsapp_token" name="whatsapp_token"
                                    value="{{ old('whatsapp_token', $settings['whatsapp_token'] ?? '') }}"
                                    placeholder="Masukkan API Token dari Fonnte">
                                <div class="form-text">
                                    Dapatkan token di <a href="https://fonnte.com" target="_blank">fonnte.com</a>.<br>
                                    Token ini digunakan untuk autentikasi ke API Fonnte.
                                </div>
                                @error('whatsapp_token')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="whatsapp_footer" class="form-label fw-semibold">Teks Footer WA (opsional)</label>
                                <textarea class="form-control @error('whatsapp_footer') is-invalid @enderror"
                                    id="whatsapp_footer" name="whatsapp_footer" rows="3"
                                    placeholder="Contoh: Pesan ini dikirim otomatis. Hubungi petugas jika ada pertanyaan.">{{ old('whatsapp_footer', $settings['whatsapp_footer'] ?? '') }}</textarea>
                                <div class="form-text">Teks ini disisipkan di akhir setiap pesan WhatsApp yang dikirim.</div>
                                @error('whatsapp_footer')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-save"></i> Simpan Pengaturan WA
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="text-muted"><i class="bi bi-info-circle"></i> Panduan</h6>
                        <ol class="mb-0 small">
                            <li>Daftar dan login ke <a href="https://fonnte.com" target="_blank">fonnte.com</a></li>
                            <li>Hubungkan nomor WhatsApp Anda di dashboard Fonnte</li>
                            <li>Salin <strong>API Token</strong> dari dashboard Fonnte dan tempelkan di kolom di atas</li>
                            <li>Ubah status menjadi <strong>Aktif</strong> dan simpan</li>
                            <li>Coba kirim notifikasi dari halaman <a href="{{ route('reports.debt') }}">Laporan Hutang</a></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
