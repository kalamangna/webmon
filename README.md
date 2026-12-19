# WebMon Sinjai

Portal pemantauan ketersediaan, latensi, sertifikat SSL, dan telemetri website resmi OPD, Kecamatan, Kelurahan, dan Desa Pemerintah Kabupaten Sinjai berbasis Laravel 12.

## Fitur Utama

- Pemeriksaan status HTTP secara paralel, pengukuran latensi, dan masa berlaku sertifikat SSL
- Sinkronisasi telemetri versi CMS, status pencadangan, dan aktivitas publikasi dari situs terhubung
- Deteksi insiden gangguan dengan pengiriman notifikasi otomatis ke grup Telegram
- Portal status publik serta pemangkasan log uptime dan telemetri berusia lebih dari 30 hari

## Prasyarat Sistem

- PHP 8.3 atau lebih baru dengan ekstensi `mbstring`, `openssl`, `pdo_mysql` atau `pdo_sqlite`, dan `curl`
- Composer 2
- Node.js 20 atau lebih baru dan npm
- SQLite untuk pengembangan lokal atau MySQL 8.0 maupun MariaDB 10.6 untuk produksi

## Langkah Instalasi

```bash
composer setup
php artisan migrate --seed
```

## Perintah Operasional Utama

```bash
# Jalankan server pengembangan lokal dan Vite secara bersamaan
composer dev

# Jalankan pengujian otomatis
composer test

# Kompilasi aset produksi
npm run build

# Periksa status HTTP dan sertifikat SSL seluruh website aktif
php artisan pantau:check-uptime

# Sinkronkan data telemetri dari endpoint CMS
php artisan pantau:sync-telemetry

# Periksa masa berlaku hosting Hostinger dan kirim peringatan ke Telegram
php artisan pantau:check-hostinger --all

# Hapus log uptime dan telemetri lebih dari 30 hari
php artisan pantau:prune-logs

# Jalankan penjadwal tugas otomatis
php artisan schedule:run
```
