# WebMon Sinjai

Portal pemantauan ketersediaan, latensi, sertifikat SSL, dan telemetri website resmi OPD, Kecamatan, Kelurahan, dan Desa Pemerintah Kabupaten Sinjai berbasis Laravel 12.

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

# Hapus log uptime dan telemetri lebih dari 30 hari
php artisan pantau:prune-logs

# Jalankan penjadwal tugas otomatis
php artisan schedule:run
```

## Konfigurasi Lingkungan Penting

| Variabel | Fungsi | Nilai Default |
| :--- | :--- | :--- |
| `SINJAI_EMAILS_API_URL` | Alamat endpoint API sinkronisasi email | `—` |
| `SINJAI_EMAILS_API_TOKEN` | Token autentikasi API sinkronisasi email | `—` |
| `TELEGRAM_BOT_TOKEN` | Token bot Telegram untuk notifikasi gangguan | `—` |
| `TELEGRAM_CHAT_ID` | ID grup tujuan notifikasi Telegram | `—` |
| `DEFAULT_MONITORING_API_KEY` | Token awal endpoint telemetri saat seeding | `—` |
