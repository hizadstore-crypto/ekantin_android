<x-app-layout>
    <style>
        * {
            box-sizing: border-box;
        }
        
        .profile-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        
        .profile-header {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #ffc107 0%, #ffca28 100%);
            border-radius: 12px;
            margin-bottom: 16px;
            color: #212529;
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 2.5rem;
            font-weight: 700;
            color: #ffc107;
            border: 4px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .profile-name {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        
        .profile-email {
            font-size: 0.8rem;
            opacity: 0.9;
        }
        
        .section-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: #212529;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #6c757d;
            margin-bottom: 6px;
            display: block;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            font-size: 0.85rem;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #ffc107;
            box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.1);
        }
        
        .btn-save {
            width: 100%;
            padding: 12px;
            background: #ffc107;
            color: #212529;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .btn-danger {
            width: 100%;
            padding: 12px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .alert-success {
            background: #d1e7dd;
            color: #0f5132;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            margin-bottom: 12px;
        }
        
        .text-danger {
            color: #dc3545;
            font-size: 0.7rem;
            margin-top: 4px;
        }
    </style>

    <div class="container-fluid" style="padding: 0 12px; max-width: 100%; overflow-x: hidden;">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-avatar">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>
            <div class="profile-name">{{ Auth::user()->name }}</div>
            <div class="profile-email">{{ Auth::user()->email }}</div>
            <div style="margin-top: 8px;">
                <span style="background: rgba(255,255,255,0.3); padding: 4px 12px; border-radius: 12px; font-size: 0.7rem; font-weight: 600;">
                    {{ ucfirst(Auth::user()->role) }}
                </span>
            </div>
        </div>

        @if (session('status') === 'profile-updated')
        <div class="alert-success">
            <i class="bi bi-check-circle"></i> Profil berhasil diperbarui!
        </div>
        @endif

        @if (session('status') === 'password-updated')
        <div class="alert-success">
            <i class="bi bi-check-circle"></i> Password berhasil diperbarui!
        </div>
        @endif

        <!-- Update Profile Information -->
        <div class="profile-card">
            <div class="section-title">
                <i class="bi bi-person-circle"></i> Informasi Profil
            </div>

            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')

                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', Auth::user()->name) }}" required>
                    @error('name')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', Auth::user()->email) }}" required>
                    @error('email')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn-save">
                    <i class="bi bi-check-circle"></i> Simpan Perubahan
                </button>
            </form>
        </div>

        <!-- Update Password -->
        <div class="profile-card">
            <div class="section-title">
                <i class="bi bi-shield-lock"></i> Ganti Password
            </div>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label">Password Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required>
                    @error('current_password')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="password" class="form-control" required>
                    @error('password')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>

                <button type="submit" class="btn-save">
                    <i class="bi bi-key"></i> Update Password
                </button>
            </form>
        </div>

        <!-- Delete Account -->
        @if(Auth::user()->role === 'admin')
        <div class="profile-card" style="border: 1px solid #dc3545;">
            <div class="section-title" style="color: #dc3545;">
                <i class="bi bi-exclamation-triangle"></i> Zona Berbahaya
            </div>

            <p style="font-size: 0.8rem; color: #6c757d; margin-bottom: 12px;">
                Menghapus akun akan menghapus semua data yang terkait. Tindakan ini tidak dapat dibatalkan.
            </p>

            <button type="button" class="btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                <i class="bi bi-trash"></i> Hapus Akun
            </button>
        </div>
        @endif
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px;">
                <form method="POST" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('DELETE')
                    
                    <div class="modal-header" style="border: none; padding: 20px 20px 0;">
                        <h5 class="modal-title" style="font-size: 1rem; font-weight: 700;">
                            <i class="bi bi-exclamation-triangle text-danger"></i> Konfirmasi Hapus Akun
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body" style="padding: 20px;">
                        <p style="font-size: 0.85rem; color: #6c757d;">
                            Apakah Anda yakin ingin menghapus akun ini? Semua data akan dihapus secara permanen.
                        </p>
                        
                        <div class="form-group">
                            <label class="form-label">Masukkan password untuk konfirmasi</label>
                            <input type="password" name="password" class="form-control" required>
                            @error('password')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="modal-footer" style="border: none; padding: 0 20px 20px;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-danger" style="border-radius: 8px;">
                            Ya, Hapus Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Show delete modal if there's password error
        @if($errors->has('password') && request()->routeIs('profile.destroy'))
            var deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
            deleteModal.show();
        @endif
    </script>
    @endpush
</x-app-layout>
