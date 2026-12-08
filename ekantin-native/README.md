# e-Kantin Pesantren Native (Android APK)

Proyek ini adalah remake aplikasi web Laravel [`hizadstore-crypto/ekantin`](https://github.com/hizadstore-crypto/ekantin.git) menjadi aplikasi **Android Native (Kotlin + Jetpack Compose + Material 3)** yang berdiri sendiri (**offline-first** menggunakan Room SQLite) dan sudah terisi otomatis dengan seluruh data dari backup SQL repositori (`edttqdqm_kantinpondok.sql`).

## Struktur Proyek
- `ekantin-native/` — Proyek Android Studio / Gradle (Kotlin + Jetpack Compose + Room).
- `ekantin-native/legacy-repo/` — Salinan utuh repositori asli Laravel untuk referensi.
- `ekantin-native/app/src/main/assets/ekantin_seed.sql` — Hasil konversi otomatis 7.958 baris data SQL dari `edttqdqm_kantinpondok.sql` (3 pengguna, 11 pengaturan, 51 santri, 33 produk, 3.398 transaksi, 4.398 detail transaksi, dan 64 riwayat approval).

## Cara Build Menjadi APK
1. Buka **Android Studio** (Ladybug / Meerkat atau lebih baru) dengan JDK 17.
2. Pilih **Open** -> arahkan ke folder `ekantin-native/`.
3. Tunggu proses *Gradle Sync* selesai.
4. Untuk membuat APK debug/install langsung ke HP:
   - Menu **Build -> Build Bundle(s) / APK(s) -> Build APK(s)**, atau jalankan `./gradlew assembleDebug`.
   - File APK akan tersedia di `app/build/outputs/apk/debug/app-debug.apk`.

## Akun Login Bawaan Data SQL
- **Admin**: `admin@kantin.net` (password sesuai akun Anda di database SQL; verifikasi BCrypt `$2y$` didukung penuh).
- **Pengurus**: `pengurus@kantin.test` (password: `password`)
- **Kasir**: `kasir@kantin.test` (password: `password`)
