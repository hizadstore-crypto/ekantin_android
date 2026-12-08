<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, user-scalable=yes">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

        <!-- Select2 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

        <style>
            :root {
                --primary-color: #ffc107;
                --primary-dark: #ffa000;
                --text-dark: #212529;
                --text-muted: #6c757d;
                --bg-light: #f8f9fa;
                --border-radius: 16px;
                --shadow-sm: 0 1px 3px rgba(0,0,0,0.08);
                --shadow-md: 0 4px 12px rgba(0,0,0,0.12);
            }

            * {
                box-sizing: border-box;
            }

            html, body {
                overflow-x: hidden;
                max-width: 100vw;
                position: relative;
            }

            body {
                background: linear-gradient(180deg, var(--primary-color) 0%, var(--primary-color) 180px, var(--bg-light) 180px, var(--bg-light) 100%);
                font-size: 14px;
                min-height: 100vh;
            }

            /* Top Header */
            .app-header {
                background: var(--primary-color);
                padding: 16px;
                color: var(--text-dark);
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                z-index: 1040;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            }

            .app-title {
                font-weight: 700;
                font-size: 1.2rem;
                margin: 0;
            }

            .header-info {
                font-size: 0.8rem;
                opacity: 0.9;
            }

            /* Main Content */
            .main-content {
                margin-top: 120px;
                padding: 0 16px 80px 16px;
                transition: none;
                max-width: 100vw;
                overflow-x: hidden;
            }

            .container-fluid {
                max-width: 100%;
                padding-left: 0 !important;
                padding-right: 0 !important;
                overflow-x: hidden;
            }

            /* Bottom Navigation */
            .bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: white;
                box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
                z-index: 1040;
                padding: 8px 0;
            }

            .bottom-nav .nav-item {
                flex: 1;
                text-align: center;
            }

            .bottom-nav .nav-link {
                color: var(--text-muted);
                padding: 8px 4px;
                font-size: 0.7rem;
                display: flex;
                flex-direction: column;
                align-items: center;
                text-decoration: none;
            }

            .bottom-nav .nav-link i {
                font-size: 1.3rem;
                margin-bottom: 4px;
            }

            .bottom-nav .nav-link.active {
                color: var(--primary-color);
            }

            /* Card Style */
            .card-modern {
                border: none;
                border-radius: var(--border-radius);
                box-shadow: var(--shadow-sm);
                background: white;
                margin-bottom: 16px;
            }

            /* Hide desktop sidebar */
            .sidebar {
                display: none;
            }

            .top-navbar {
                display: none;
            }

            /* Stats Grid */
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
                margin-bottom: 16px;
            }

            .stat-box {
                background: var(--primary-color);
                padding: 12px;
                border-radius: 12px;
                text-align: center;
                box-shadow: var(--shadow-sm);
            }

            .stat-box i {
                font-size: 1.2rem;
                margin-bottom: 4px;
            }

            .stat-box .value {
                font-size: 1.1rem;
                font-weight: 700;
                color: var(--text-dark);
            }

            .stat-box .label {
                font-size: 0.7rem;
                color: var(--text-dark);
                opacity: 0.8;
            }

            /* Menu Grid */
            .menu-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 12px;
                margin-bottom: 16px;
            }

            .menu-item {
                background: white;
                padding: 16px 8px;
                border-radius: 12px;
                text-align: center;
                text-decoration: none;
                color: var(--text-dark);
                box-shadow: var(--shadow-sm);
                transition: transform 0.2s;
            }

            .menu-item:active {
                transform: scale(0.95);
            }

            .menu-item i {
                font-size: 2rem;
                margin-bottom: 8px;
                display: block;
            }

            .menu-item .menu-label {
                font-size: 0.8rem;
                font-weight: 500;
            }

            /* Large Action Button */
            .action-btn-large {
                background: var(--primary-color);
                color: var(--text-dark);
                border: none;
                border-radius: 12px;
                padding: 16px;
                width: 100%;
                font-size: 1rem;
                font-weight: 600;
                box-shadow: var(--shadow-md);
            }

            /* Mobile Responsive */
            @media (max-width: 768px) {
                body {
                    font-size: 13px;
                }
                .main-content {
                    margin-left: 0 !important;
                    padding: 0 12px 80px 12px;
                }
```
                .sidebar {
                    transform: translateX(-100%);
                    transition: transform 0.3s;
                    z-index: 1050 !important;
                }
                .sidebar.show {
                    transform: translateX(0);
                }
                .mobile-menu-btn {
                    display: block !important;
                    position: fixed;
                    top: 65px;
                    left: 10px;
                    z-index: 1040;
                    background: #343a40;
                    color: white;
                    border: none;
                    padding: 8px 12px;
                    border-radius: 5px;
                    font-size: 20px;
                    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
                }
                .mobile-overlay {
                    display: none;
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.5);
                    z-index: 1045;
                }
                .mobile-overlay.show {
                    display: block;
                }
                .card {
                    margin-bottom: 15px;
                }
                .btn {
                    padding: 8px 12px;
                    font-size: 13px;
                }
                .btn i {
                    font-size: 14px;
                }
                .btn-sm {
                    padding: 5px 10px;
                    font-size: 12px;
                }
                h1, .h1 { font-size: 1.5rem; }
                h2, .h2 { font-size: 1.35rem; }
                h3, .h3 { font-size: 1.2rem; }
                h4, .h4 { font-size: 1.05rem; }
                h5, .h5 { font-size: 0.95rem; }
                .table {
                    font-size: 11px;
                }
                .table-responsive {
                    overflow-x: auto;
                    -webkit-overflow-scrolling: touch;
                }
                .table th, .table td {
                    padding: 6px 4px;
                    white-space: nowrap;
                    font-size: 11px;
                }
                .form-control, .form-select {
                    font-size: 13px;
                    padding: 8px;
                }
                .badge {
                    font-size: 0.7rem;
                }
                .alert {
                    font-size: 13px;
                    padding: 10px;
                }
            }

            .mobile-menu-btn {
                display: none;
            }

            /* Touch-friendly tap targets */
            a, button, .btn {
                min-height: 44px;
                display: inline-flex;
                align-items: center;
            }

            /* Pagination Responsive */
            .pagination {
                font-size: 0.75rem;
                gap: 4px;
                flex-wrap: wrap;
                justify-content: center;
                margin: 0;
            }

            .pagination .page-item {
                margin: 2px;
            }

            .pagination .page-link {
                padding: 6px 10px;
                border-radius: 6px;
                min-width: 36px;
                min-height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            /* Prevent any element from exceeding viewport */
            img, svg, video, iframe, table {
                max-width: 100%;
            }

            img, svg, video {
                height: auto;
            }

            /* Profile Dropdown */
            .profile-dropdown {
                position: relative;
            }

            .profile-dropdown-btn {
                background: rgba(33,37,41,0.1);
                width: 36px;
                height: 36px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                border: none;
                cursor: pointer;
                color: #212529;
            }

            .profile-dropdown-btn:hover {
                background: rgba(33,37,41,0.2);
            }

            .profile-dropdown-menu {
                position: absolute;
                top: 100%;
                right: 0;
                margin-top: 8px;
                background: white;
                border-radius: 12px;
                box-shadow: 0 4px 16px rgba(0,0,0,0.15);
                min-width: 200px;
                overflow: hidden;
                display: none;
                z-index: 1060;
            }

            .profile-dropdown-menu.show {
                display: block;
            }

            .profile-dropdown-menu::before {
                content: '';
                position: absolute;
                top: -8px;
                right: 10px;
                width: 0;
                height: 0;
                border-left: 8px solid transparent;
                border-right: 8px solid transparent;
                border-bottom: 8px solid white;
            }

            .profile-dropdown-item {
                display: flex;
                align-items: center;
                padding: 12px 16px;
                color: #212529;
                text-decoration: none;
                transition: background 0.2s;
                gap: 10px;
            }

            .profile-dropdown-item:hover {
                background: var(--bg-light);
            }

            .profile-dropdown-item i {
                font-size: 1.1rem;
                width: 24px;
                text-align: center;
            }

            .profile-dropdown-divider {
                height: 1px;
                background: #dee2e6;
                margin: 4px 0;
            }

            .profile-dropdown-item.text-danger:hover {
                background: #fee;
            }
        </style>

        <!-- Scripts -->
        {{-- @vite(['resources/css/app.css', 'resources/js/app.js']) --}}
    </head>
    <body class="font-sans antialiased">
        <div class="d-flex">
            @include('layouts.navigation')

            <div class="main-content flex-grow-1">
                <div class="app-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="app-title">{{ setting('app_name', 'Kantin Pesantren') }}</div>
                            <div class="header-info">{{ setting('pesantren_name', 'Pesantren') }}</div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="text-end">
                                <div style="font-size: 0.8rem; font-weight: 600; line-height: 1.2;">{{ Auth::user()->name }}</div>
                                <div style="font-size: 0.65rem; opacity: 0.85; background: rgba(33,37,41,0.1); padding: 2px 8px; border-radius: 8px; display: inline-block; margin-top: 2px;">
                                    {{ ucfirst(Auth::user()->role) }}
                                </div>
                            </div>
                            <div class="profile-dropdown">
                                <button class="profile-dropdown-btn" type="button" id="profileDropdown">
                                    <i class="bi bi-person-circle" style="font-size: 1.3rem;"></i>
                                </button>
                                <div class="profile-dropdown-menu" id="profileDropdownMenu">
                                    <a href="{{ route('profile.edit') }}" class="profile-dropdown-item">
                                        <i class="bi bi-person"></i>
                                        <span>Profil Saya</span>
                                    </a>
                                    <div class="profile-dropdown-divider"></div>
                                    <form method="POST" action="{{ route('logout') }}" id="logoutForm">
                                        @csrf
                                        <button type="submit" class="profile-dropdown-item text-danger w-100 border-0 bg-transparent text-start">
                                            <i class="bi bi-box-arrow-right"></i>
                                            <span>Logout</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <!-- Alerts -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show mx-3 mt-3" role="alert" style="border-radius: 12px;">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error') || $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show mx-3 mt-3" role="alert" style="border-radius: 12px;">
                            @if(session('error'))
                                {{ session('error') }}
                            @endif

                            @if($errors->any() && !session('error'))
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Page Content -->
                    <main>
                        {{ $slot }}
                    </main>
                </div>

                <!-- Bottom Navigation -->
                <div class="bottom-nav">
                    <div class="d-flex justify-content-around">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="bi bi-house-door-fill"></i>
                            <span>Home</span>
                        </a>
                        @if (Auth::user()->role === 'admin')
                        <a href="{{ route('transactions.purchase.form') }}" class="nav-link {{ request()->routeIs('transactions.purchase.*') ? 'active' : '' }}">
                            <i class="bi bi-cart-fill"></i>
                            <span>Transaksi</span>
                        </a>
                        @endif
                        <a href="{{ route('santri.index') }}" class="nav-link {{ request()->routeIs('santri.*') ? 'active' : '' }}">
                            <i class="bi bi-people-fill"></i>
                            <span>Santri</span>
                        </a>
                        @if(Auth::user()->role !== 'kasir')
                        <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                            <i class="bi bi-box-seam-fill"></i>
                            <span>Produk</span>
                        </a>
                        @endif
                        <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                            <i class="bi bi-file-earmark-text-fill"></i>
                            <span>Laporan</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

        <!-- jQuery (required for Select2) -->
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

        <!-- Select2 JS -->
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            // Profile dropdown toggle
            document.addEventListener('DOMContentLoaded', function() {
                const profileBtn = document.getElementById('profileDropdown');
                const profileMenu = document.getElementById('profileDropdownMenu');

                if (profileBtn && profileMenu) {
                    profileBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        profileMenu.classList.toggle('show');
                    });

                    // Close dropdown when clicking outside
                    document.addEventListener('click', function(e) {
                        if (!profileBtn.contains(e.target) && !profileMenu.contains(e.target)) {
                            profileMenu.classList.remove('show');
                        }
                    });
                }
            });
        </script>

        @stack('scripts')
    </body>
</html>
