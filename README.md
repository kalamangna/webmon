# WebMon Sinjai

WebMon Sinjai memantau ketersediaan, latensi, sertifikat SSL, dan telemetri website OPD, Kecamatan, Kelurahan, serta Desa di Kabupaten Sinjai. Aplikasi ini memakai Laravel 13.

## Fitur Utama

- Cek status HTTP paralel, latensi, dan masa berlaku sertifikat SSL
- Sinkronisasi versi CMS, status pencadangan, dan aktivitas publikasi situs terhubung
- Deteksi gangguan dan kirim notifikasi ke grup Telegram
- Portal status publik read-only dan pemangkasan log berusia lebih dari 30 hari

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
# Jalankan server lokal dan Vite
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
