# Aplikasi Manajemen Kantin Pondok Pesantren

Aplikasi web untuk mengelola transaksi kantin pondok pesantren dengan sistem deposit, hutang, dan persetujuan.

## Features

- **Multi-Role System**: Admin, Pengurus, dan Kasir dengan akses berbeda
- **Manajemen Santri**: CRUD santri dengan tracking saldo (deposit/hutang)
- **Sistem Approval Hutang**: Pengurus menyetujui/memblokir kemampuan santri berhutang
- **3 Metode Pembayaran**: Cash, Deposit (saldo titipan), dan Hutang
- **Transaksi Lengkap**: Deposit masuk, Pembelian (POS style), Pembayaran hutang, Penarikan saldo
- **Laporan**: Harian, bulanan, per santri, hutang, produk terlaris
- **Dashboard**: Dashboard berbeda untuk setiap role dengan statistik real-time

## Tech Stack

- Laravel 10+
- MySQL
- Blade Templates
- Bootstrap 5 / Tailwind CSS
- Laravel Breeze (Authentication)

## Installation

### 1. Clone & Setup

```bash
cd c:\laragon\www\kantin
composer install
```

### 2. Environment Configuration

Copy `.env.example` ke `.env` dan update konfigurasi database:

```env
APP_NAME="Kantin Pesantren"
DB_DATABASE=kantin_pesantren
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Generate Application Key

```bash
php artisan key:generate
```

### 4. Database Setup

**PENTING**: Pastikan extension PHP MySQL sudah aktif di php.ini:
- `extension=pdo_mysql`
- `extension=mysqli`

Buat database:
```sql
CREATE DATABASE kantin_pesantren CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Jalankan migrations:
```bash
php artisan migrate
```

### 5. Seed Data

Seed database dengan data testing:
```bash
php artisan db:seed
```

Data yang di-generate:
- **3 Users**:
  - Admin: `admin@kantin.test` / `password`
  - Pengurus: `pengurus@kantin.test` / `password`
  - Kasir: `kasir@kantin.test` / `password`
- **50 Santri** dengan berbagai status (belum diizinkan, diizinkan, diblokir)
- **30 Produk** (10 produk spesifik + 20 random)

### 6. Install NPM Dependencies (Optional untuk frontend assets)

```bash
npm install
npm run dev
```

### 7. Run Application

```bash
php artisan serve
```

Akses aplikasi di: `http://localhost:8000`

## Default Login Credentials

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@kantin.test | password |
| Pengurus | pengurus@kantin.test | password |
| Kasir | kasir@kantin.test | password |

## User Roles & Permissions

### Admin
- Full access ke semua modul
- Manage users, santri, produk
- View semua laporan dan dashboard

### Pengurus
- Approve/block santri untuk berhutang
- Set dan ubah batas hutang santri
- View laporan lengkap
- Monitor hutang santri

### Kasir
- Input transaksi (deposit, pembelian, pembayaran hutang, penarikan)
- View data santri (read-only untuk status)
- View laporan terbatas
- POS interface untuk pembelian

## Main Features Guide

### 1. Manajemen Santri
- Path: `/santri`
- CRUD santri dengan nomor induk, nama, kelas/kamar, data orang tua
- Track saldo (positif = deposit, negatif = hutang)
- View history transaksi per santri

### 2. Sistem Approval Hutang
- Path: `/approval`
- Pengurus approve santri untuk berhutang dengan batas tertentu
- Blokir santri yang bermasalah
- Ubah batas hutang
- View history approval

### 3. Transaksi
#### Deposit Masuk (Top Up)
- Path: `/transactions/deposit`
- Santri/orang tua menitipkan uang

#### Pembelian (POS)
- Path: `/transactions/purchase`
- Interface POS untuk kasir
- Support 3 metode: Cash, Deposit, Hutang
- Validasi otomatis untuk limit hutang

#### Pembayaran Hutang
- Path: `/transactions/payment`
- Bayar hutang (bisa sebagian/lunas)

#### Penarikan Saldo
- Path: `/transactions/withdrawal`
- Tarik saldo deposit

### 4. Laporan
- **Daily**: `/reports/daily` - Laporan harian dengan breakdown transaksi
- **Monthly**: `/reports/monthly` - Laporan bulanan aggregat
- **Per Santri**: `/reports/per-santri` - Riwayat transaksi santri dengan periode
- **Debt Report**: `/reports/debt` - Daftar santri berhutang
- **Top Products**: `/reports/top-products` - Ranking produk terlaris

## Artisan Commands

### Generate Monthly Reports

```bash
php artisan report:generate-monthly
```

Options:
- `--month=N` : Bulan (1-12), default bulan sekarang
- `--year=YYYY` : Tahun, default tahun sekarang

Example:
```bash
php artisan report:generate-monthly --month=12 --year=2025
```

## Database Schema

Lihat detail schema di `COPILOT_INSTRUCTIONS.md`

### Tabel Utama:
- `users` - User (admin, pengurus, kasir)
- `santri` - Data santri
- `products` - Produk kantin
- `transactions` - Transaksi (semua jenis)
- `transaction_details` - Detail item per transaksi
- `santri_approval_history` - History approval hutang
- `monthly_reports` - Laporan bulanan per santri

## Business Logic

### Saldo Santri
- **Positif**: Santri memiliki deposit (saldo titipan)
- **Negatif**: Santri berhutang
- **Zero**: Tidak ada saldo/hutang

### Hutang Rules
1. Santri harus diizinkan (`status_hutang = 'diizinkan'`)
2. Tidak boleh melebihi `batas_hutang`
3. Santri harus aktif (`is_active = true`)
4. Validasi otomatis saat transaksi

### Transaction Types
- `pembelian_cash` - Bayar cash
- `pembelian_deposit` - Bayar pakai deposit
- `pembelian_hutang` - Berhutang
- `deposit_masuk` - Top up saldo
- `pembayaran_hutang` - Bayar hutang
- `penarikan_saldo` - Tarik saldo

## Development Notes

### Services Layer
Business logic ada di `app/Services/`:
- `SaldoService` - Manage saldo dan validasi
- `TransactionService` - Process semua jenis transaksi
- `ReportService` - Generate dan retrieve reports

### Middleware
- `role` - Check user role, usage: `->middleware('role:admin,pengurus')`

### Models
Semua models sudah include relationships dan helper methods.

## Troubleshooting

### Database Connection Error
- Pastikan MySQL running
- Cek credentials di `.env`
- Pastikan extension `pdo_mysql` dan `mysqli` aktif

### "could not find driver"
**SOLUSI UTAMA**: Enable extension MySQL di `php.ini`:

1. **Laragon**: Buka file `c:\laragon\bin\php\php-8.x.x-Win32-vs16-x64\php.ini`
2. Cari dan **uncomment** (hapus titik koma di depan) baris:
   ```ini
   extension=mysqli
   extension=pdo_mysql
   ```
3. **Restart terminal** atau restart Laragon
4. **Verifikasi**: Jalankan `php -m | findstr mysql` untuk memastikan extension aktif

### Composer tidak ditemukan
Gunakan path lengkap:
```bash
c:\laragon\bin\composer\composer.bat install
```

### Permission Denied (403)
- Pastikan login dengan role yang sesuai
- Cek middleware di routes

### Port sudah digunakan
Ubah port di `.env`:
```env
APP_URL=http://localhost:8001
```
Jalankan:
```bash
php artisan serve --port=8001
```

## Future Enhancements (Optional)

- Barcode scanner support
- WhatsApp integration untuk notifikasi
- Export laporan ke PDF/Excel
- Multi-kasir dengan shift management
- Mobile responsive UI improvements
- API untuk mobile app

## License

This project is proprietary software for Pondok Pesantren use.

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 2000 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
