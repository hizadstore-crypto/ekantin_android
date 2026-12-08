<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak - {{ config('app.name', 'Kantin') }}</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <style>
        :root {
            --primary-color: #ffc107;
            --primary-dark: #ffa000;
            --text-dark: #212529;
        }

        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Figtree', sans-serif;
        }

        .error-container {
            text-align: center;
            max-width: 500px;
            padding: 40px;
            background: white;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .error-icon {
            font-size: 80px;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .error-code {
            font-size: 100px;
            font-weight: 800;
            color: var(--text-dark);
            line-height: 1;
            margin-bottom: 10px;
            opacity: 0.1;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            z-index: 0;
            top: 20%;
        }

        .error-title {
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: var(--text-dark);
            position: relative;
            z-index: 1;
        }

        .error-message {
            color: #6c757d;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--text-dark);
            font-weight: 600;
            padding: 12px 30px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.3);
        }
    </style>
</head>

<body>
    <div class="error-code">403</div>
    <div class="error-container">
        <div class="error-icon">
            <i class="bi bi-shield-lock-fill"></i>
        </div>
        <h1 class="error-title">Ups! Akses Terbatas</h1>
        <p class="error-message">
            Mohon maaf, Anda tidak memiliki izin untuk mengakses halaman ini. Halaman ini hanya tersedia untuk akun
            dengan jabatan yang sesuai.
        </p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">
            <i class="bi bi-house-door-fill me-2"></i>Kembali ke Dashboard
        </a>
    </div>
</body>

</html>