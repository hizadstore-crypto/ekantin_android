<x-guest-layout>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            overflow: hidden;
            position: fixed;
            width: 100%;
        }

        body {
            background: linear-gradient(135deg, #ffc107 0%, #ff6f00 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-wrapper {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .login-container {
            max-width: 340px;
            width: 100%;
            margin: auto;
        }

        .login-logo {
            text-align: center;
            margin-bottom: 16px;
        }

        .logo-circle {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            padding: 8px;
        }

        .logo-circle img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .logo-circle i {
            font-size: 2.2rem;
            color: #ffc107;
        }

        .app-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: white;
            margin-bottom: 3px;
        }

        .app-subtitle {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .login-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
        }

        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #212529;
            margin-bottom: 5px;
            display: block;
        }

        .form-control {
            border-radius: 8px;
            padding: 9px 12px;
            border: 1px solid #dee2e6;
            font-size: 0.85rem;
            width: 100%;
            transition: all 0.2s;
        }

        .form-control:focus {
            border-color: #ffc107;
            box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.15);
            outline: none;
        }

        .mb-3 {
            margin-bottom: 12px;
        }

        .btn-login {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #212529;
            border: none;
            border-radius: 8px;
            padding: 10px;
            font-size: 0.9rem;
            font-weight: 700;
            width: 100%;
            margin-top: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #ffca28 0%, #ffa726 100%);
            transform: translateY(-1px);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-check-input {
            cursor: pointer;
        }

        .remember-me {
            font-size: 0.8rem;
            cursor: pointer;
        }

        .forgot-link {
            text-align: center;
            margin-top: 10px;
            font-size: 0.8rem;
        }

        .forgot-link a {
            color: #ffc107;
            text-decoration: none;
            font-weight: 600;
        }

        .alert-success {
            background: #d1e7dd;
            border: 1px solid #badbcc;
            color: #0f5132;
            border-radius: 8px;
            padding: 8px;
            font-size: 0.8rem;
            margin-bottom: 10px;
        }

        .invalid-feedback {
            font-size: 0.7rem;
            margin-top: 3px;
            color: #dc3545;
            display: block;
        }

        .is-invalid {
            border-color: #dc3545;
        }
    </style>

    <div class="login-wrapper">
        <div class="login-container">
            <!-- Logo & Title -->
            <div class="login-logo">
                <div class="logo-circle">
                    @php
                        $logoPath = null;
                        $logoSetting = setting('logo');
                        if ($logoSetting && $logoSetting !== '') {
                            $publicPath = public_path('storage/' . $logoSetting);
                            if (file_exists($publicPath) && is_file($publicPath)) {
                                $logoPath = asset('storage/' . $logoSetting) . '?v=' . time();
                            }
                        }
                    @endphp
                    @if($logoPath)
                        <img src="{{ $logoPath }}" alt="Logo">
                    @else
                        <i class="bi bi-shop"></i>
                    @endif
                </div>
                <div class="app-title">PONPES ANAK-ANAK<br>ROHMATUL UMMAH</div>
                <div class="app-subtitle">Sistem Manajemen Kantin</div>
            </div>

            <!-- Login Card -->
            <div class="login-card">
                <!-- Session Status -->
                @if (session('status'))
                    <div class="alert-success">
                        <i class="bi bi-check-circle"></i> {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <!-- Email -->
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="bi bi-envelope"></i> Email
                        </label>
                        <input id="email" class="form-control @error('email') is-invalid @enderror" type="email"
                            name="email" value="{{ old('email') }}" placeholder="Masukkan email" required autofocus
                            autocomplete="username">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Password -->
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="bi bi-lock"></i> Password
                        </label>
                        <input id="password" class="form-control @error('password') is-invalid @enderror"
                            type="password" name="password" placeholder="Masukkan password" required
                            autocomplete="current-password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Remember Me -->
                    <div class="mb-3 form-check">
                        <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
                        <label class="form-check-label remember-me" for="remember_me">
                            Ingat saya
                        </label>
                    </div>

                    <!-- Login Button -->
                    <button type="submit" class="btn-login">
                        <i class="bi bi-box-arrow-in-right"></i> Masuk
                    </button>

                    <!-- Forgot Password -->
                    @if (Route::has('password.request'))
                        <div class="forgot-link">
                            <a href="{{ route('password.request') }}">
                                Lupa password?
                            </a>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</x-guest-layout>