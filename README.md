# Monitoring Website Pemkab Sinjai

Sistem pemantauan ketersediaan, latensi, sertifikat SSL, dan telemetri website resmi OPD, Kecamatan, Kelurahan, dan Desa di Kabupaten Sinjai berbasis Laravel 12 dan Filament v5. Portal status publik tersedia pada halaman utama, sedangkan pengelolaan domain dan telemetri internal berada pada panel admin.

## Prasyarat Sistem

- PHP 8.2 atau lebih baru dengan ekstensi `mbstring`, `openssl`, `pdo_mysql` atau `pdo_sqlite`, dan `curl`
- Composer 2.x
- Node.js 20+ dan npm
- MySQL 8.0+ atau MariaDB 10.6+ untuk produksi, atau SQLite untuk pengembangan lokal

## Instalasi Lokal

```bash
git clone https://github.com/kalamangna/webmon.git
cd webmon
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Jalankan server pengembangan:

```bash
php artisan serve
```

Portal status publik dapat diakses melalui `http://localhost:8000` dan panel admin melalui `http://localhost:8000/admin`.

## Perintah Operasional Utama

- `php artisan pantau:check-uptime` — Memeriksa status HTTP secara paralel dan sertifikat SSL seluruh website aktif.
- `php artisan pantau:sync-telemetry` — Menyinkronkan data versi CMS, status backup, aktivitas berita, dan layanan dari endpoint telemetri.
- `php artisan pantau:prune-logs` — Menghapus log uptime dan snapshot telemetri yang berusia lebih dari 30 hari.
- `php artisan schedule:run` — Menjalankan jadwal otomatis pengecekan uptime setiap 5 menit, telemetri setiap 2 jam, dan pemangkasan log setiap pukul 03:00.

## Konfigurasi Lingkungan Penting

Salin `.env.example` ke `.env` dan sesuaikan variabel berikut pada lingkungan produksi:

- `APP_NAME="Monitoring Website Pemkab Sinjai"`
- `APP_URL=https://webmon.sinjaikab.go.id`
- `APP_ENV=production` dan `APP_DEBUG=false`
- `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_CHAT_ID` untuk pengiriman notifikasi gangguan ke Telegram
- `DEFAULT_MONITORING_API_KEY` sebagai token awal saat menjalankan `WebsiteSeeder`
