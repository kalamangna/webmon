# Changelog - Monitoring Website Pemkab Sinjai

Semua perubahan signifikan pada proyek ini akan didokumentasikan di berkas ini sesuai format [Keep a Changelog](https://keepachangelog.com/id/1.0.0/).

## [1.8.7] - 2026-12-28

### Diperbaiki
- **Sinkronisasi Migrasi Wilayah (`SinjaiEmailsSyncService`, `SinjaiEmailsSyncTest`)**: Memperbarui kolom `platform` dan `is_waf_protected` secara otomatis untuk kategori `desa`, `kelurahan`, dan `kecamatan` agar migrasi dari `SIDEKA-NG` ke `CMS Desa` ikut mematikan flag WAF tanpa menimpa label manual OPD, serta menyinkronkan status `is_active`/`unregistered`.

## [1.8.6] - 2026-12-24

### Diperbaiki
- **Responsivitas Detail Website & Paginasi Tablet (`show.blade.php`, `tailwind-id.blade.php`)**: Menyesuaikan ukuran teks KPI `Masa Aktif SSL` menjadi `text-base leading-snug sm:text-xl lg:text-2xl` agar label `Kedaluwarsa (X hari lalu)` rapi di layar `320px`, mengubah bar riwayat 48 segmen mobile menjadi `grid grid-cols-12` (4 baris simetris tanpa baris yatim), serta menambahkan `flex-wrap justify-end` pada tombol nomor paginasi agar tidak overflow di tablet `640px–767px`.

## [1.8.5] - 2026-12-24

### Diubah
- **Rebranding Visual Harbor Ledger (`app.css`, `vite.config.js`, `public.blade.php`, `index.blade.php`, `show.blade.php`, `status-badge.blade.php`, `tailwind-id.blade.php`)**: Memperbarui tema portal publik dari biru cobalt dan slate ke palet Marine Teal (`#0f5c6e` / `#4eb1c4`) dan netral batu mineral hangat terang (`#f6f7f5`) serta gelap (`#0c1214`), memisahkan tipografi `Plus Jakarta Sans` (`400–700`) dan `JetBrains Mono` (`400`, `600`, `tabular-nums`) untuk data telemetri, menyelaraskan `<meta name="theme-color">`, menambahkan border `1px` pada `<x-status-badge>`, dan memberi tint latar lembut pada baris serta kartu berstatus `offline` atau `degraded`.
- **Sinkronisasi Sistem Desain (`DESIGN.md`, `.impeccable/design.json`)**: Memperbarui dokumentasi token, ramp warna, tipografi, snippet komponen, dan menghapus drift warna slate lama pada `@media print` (`#10191c` dan `#dce1df`).
- **Aksesibilitas, Responsivitas, & Konsistensi Teks (`index.blade.php`, `show.blade.php`, `tailwind-id.blade.php`)**: Menambahkan `aria-label="Halaman X"` pada tautan angka paginasi, menambahkan legenda `Online` / `Lambat` / `Gangguan` di atas bar riwayat, menurunkan lebar minimum grafik SVG mobile menjadi `480px` disertai petunjuk `Geser grafik ke samping.`, menyatukan label `Ketersediaan 24 Jam`, `Hapus Filter`, `Prioritas Status`, serta mencegah pembungkusan tombol filter di layar `1024px`.

## [1.8.4] - 2026-12-23

### Ditambahkan
- **Dokumentasi Produk & Sistem Desain (`PRODUCT.md`, `DESIGN.md`, `.impeccable/design.json`)**: Menambahkan catatan konteks produk, token visual Tailwind v4 `oklch(...)`, panduan tipografi, tata letak responsif, aturan aksesibilitas, dan sidecar komponen self-contained.
- **Dukungan Safe-Area & Mode Cetak (`app.css`, `public.blade.php`, `index.blade.php`, `show.blade.php`)**: Menambahkan `viewport-fit=cover`, utility `.safe-px`, `.safe-pb`, `.safe-bleed` untuk scroll-snap tab kategori mobile yang selaras notch/home indicator, serta `@media print` dan `print:hidden` agar kontrol interaktif tidak ikut tercetak.
- **Aset Ikon Ringan (`public/logo-sm.webp`, `public/favicon.ico`)**: Menyediakan logo header WebP `96×96` (`4,5 KB`, lebih ringan 95,9% dari `logo.png`) dan `favicon.ico` multi-size (`16`/`32`/`48`).

### Diubah
- **Responsif & Aksesibilitas Portal Publik (`public.blade.php`, `index.blade.php`, `show.blade.php`, `tailwind-id.blade.php`)**: Menambahkan skip-link `#main-content`, `<h1>` pada beranda, `aria-current="page"`, `aria-disabled="true"`, `aria-hidden="true"` pada elipsis paginasi, `aria-label` kontekstual pada tombol tema (`Mode gelap`) dan tautan baris/tab baru, ringkasan `role="img"` pada bar riwayat, serta penggunaan ulang `<x-status-badge>`. Mengubah KPI menjadi 4 kolom di tablet (`md:grid-cols-4`), menambah `last:odd:md:col-span-2` pada grid kartu ganjil, memperbesar teks `<select>` mobile ke `16px`, menaikkan target sentuh mobile ke `44px`, memperbaiki rasio grafik SVG latensi mobile, mengubah tabel log detail `< 640px` ke daftar kartu baris ringkas, merapikan paginasi `320px`, dan mengaktifkan `motion-safe:scroll-smooth`.
- **Tipografi & Kontras WCAG AA (`vite.config.js`, `index.blade.php`, `show.blade.php`, `tailwind-id.blade.php`)**: Membundel bobot `700` `Instrument Sans`, menerapkan `tabular-nums` pada angka KPI dan kolom numerik, menaikkan kontras peringatan SSL (`text-amber-700`), KPI online (`text-emerald-700`), placeholder (`slate-500`/`slate-400`), tanda `-`, dan tombol paginasi nonaktif mode gelap.
- **Optimasi Layout & Teks UI (`public.blade.php`, `index.blade.php`, `show.blade.php`, `README.md`)**: Menghapus pemuatan `resources/js/app.js` kosong di layout publik, membungkus logo header dengan `<picture>` WebP, menyederhanakan label filter (`Terapkan`, `Hapus Filter`, `Latensi Terendah`/`Tertinggi`, `Rata-rata Latensi`, `Terlama`), memperbaiki deskripsi `meta` tanpa em dash, dan memperbarui versi Laravel di `README.md` menjadi Laravel 13.

### Diperbaiki
- **Validasi Input & Keamanan Portal (`PublicStatusController`, `Website`, `CsirtIncidentNotification`, `index.blade.php`)**: Membatasi nilai `category`, `status`, dan `sort` ke whitelist, memotong panjang `platform` (`60`) dan `search` (`100`), meng-escape wildcard SQL `LIKE`, menyembunyikan `api_key` lewat `$hidden`, memvalidasi skema URL `http(s)` tombol notifikasi CSIRT, dan menambahkan flag `JSON_HEX_*` pada JSON-LD.
- **Double HTML-Escaping Metadata & SSL Kedaluwarsa (`public.blade.php`, `index.blade.php`, `show.blade.php`)**: Mendekode section metadata satu kali sebelum dicetak ulang dengan `{{ }}` agar karakter `&` atau `'` tidak ter-escape ganda, mendaftarkan `favicon.ico` dan `sizes="512x512"` pada `<head>`, serta menampilkan status `Kedaluwarsa` berwarna merah ketika `ssl_days_left < 0`.

## [1.8.3] - 2026-12-20

### Diubah
- **Transisi Perpindahan Tema (`app.css`, `public.blade.php`)**: Memperhalus perpindahan light/dark mode menggunakan View Transitions API (`240ms cubic-bezier(0.22, 1, 0.36, 1)`), fallback sementara kelas `html.theme-transitioning` untuk browser lama, animasi rotasi/skala ikon matahari dan bulan, sinkronisasi `color-scheme` serta `<meta name="theme-color">`, dan dukungan `prefers-reduced-motion: reduce`.

## [1.8.2] - 2026-12-20

### Ditambahkan
- **Ringkasan Backup & Google Drive di Notifikasi Hosting (`HostingerExpiryService`)**: Menyisipkan tanggal backup terakhir dan status `gdrive aktif` / `gdrive bermasalah` / `tanpa gdrive` dari tabel `websites` pada setiap baris peringatan masa aktif hosting di Telegram.
- **Dead Man's Switch Backup Saat Situs Offline (`TelemetrySyncService`, `routes/console.php`, `BackupExpiryIntegrationTest`)**: Memeriksa umur `latest_backup_at` (> 28 jam) pada situs aktif yang berstatus `offline` di dalam `pantau:sync-telemetry` sehingga status berubah menjadi `overdue` dan peringatan `Backup Terlambat` tetap terkirim dengan penanda `• situs offline` tanpa duplikasi.

## [1.8.1] - 2026-12-19

### Ditambahkan
- **Peringatan Token API & Gangguan Hostinger (`HostingerExpiryService`, `routes/console.php`, `HostingerExpiryTest`)**: Menambahkan pengiriman notifikasi Telegram maksimal 1x per hari (berbasis cache) saat pengambilan data API Hostinger gagal, dengan pesan kritis `Token API Hostinger Kedaluwarsa` untuk HTTP `401`/`403` dan peringatan `Gagal Cek Hosting Hostinger` untuk error koneksi atau server lainnya agar kegagalan pada cron tidak senyap.
- **Dokumentasi Variabel Telegram (`.env.example`)**: Menambahkan `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_CHAT_ID` sebagai rujukan konfigurasi lingkungan.

### Diubah
- **Penyeragaman Format & Case Notifikasi Telegram (`HostingerExpiryService`, `UptimeCheckerService`, `HostingerExpiryTest`)**: Menyelaraskan judul notifikasi hosting ke pola Title Case (`Hosting: {n} Perlu Perhatian`, `Ringkasan Hosting: {n} Domain`, `Hosting {Status}: {domain}` dengan `ucwords`), menggunakan pemisah `•` dan satu baris per domain, menerjemahkan status ke bahasa Indonesia, memformat angka ribuan, menyamakan format tanggal ke `d M Y`, serta menurunkan huruf label fallback `timeout` dan `tidak ada respons`.

### Diperbaiki
- **Zona Waktu Jadwal & Pelaporan Error Hosting (`routes/console.php`, `HostingerExpiryService`)**: Menambahkan `->timezone('Asia/Makassar')` pada jadwal `pantau:check-hostinger` agar berjalan tepat pukul 08:00 WITA (sebelumnya 08:00 UTC / 16:00 WITA), membungkus pengiriman Telegram dengan `try/catch` serta pencatatan `Log::warning`, mencegah cache deduplikasi ditulis bila pengiriman gagal, dan mengembalikan exit code `1` pada `--notify-test` saat notifikasi gagal terkirim.

## [1.8.0] - 2026-12-19

### Ditambahkan
- **Pemantauan Masa Berlaku Hosting Hostinger (`HostingerExpiryService`, `pantau:check-hostinger`, `routes/console.php`)**: Menambahkan integrasi API Billing & Hosting Hostinger yang mendukung banyak token terpisah koma dengan deduplikasi per `subscription_id`, evaluasi status non-`active` serta ambang kedaluwarsa (`H-90`, `H-30`, `H-14`, `H-7`, `H-3`, `H-1`, dan `expired`), pencegahan duplikasi notifikasi berbasis cache, pengiriman peringatan ke Telegram lewat `CsirtIncidentNotification`, jadwal harian pukul 08:00 WITA, serta opsi `--all` dan `--notify-test`.
- **Konfigurasi & Pengujian (`config/services.php`, `.env.example`, `HostingerExpiryTest`)**: Menambahkan konfigurasi `services.hostinger` dan pengujian otomatis untuk deduplikasi multi-token, peringatan kedaluwarsa, penekanan duplikat, dan ringkasan berbahasa Indonesia.

## [1.7.6] - 2026-12-16

### Diubah
- **Penyesuaian Struktur Dokumentasi (`README.md`)**: Menambahkan bagian `Fitur Utama` dalam format daftar poin ringkas serta menghapus bagian `Konfigurasi Lingkungan Penting`.

## [1.7.5] - 2026-12-16

### Diubah
- **Standarisasi Dokumentasi (`README.md`)**: Menyelaraskan struktur bagian prasyarat sistem, langkah instalasi menggunakan `composer setup`, blok perintah operasional, serta tabel konfigurasi variabel lingkungan penting.

## [1.7.4] - 2026-12-08

### Diperbaiki
- **Opsi IPv4 Guzzle (`UptimeCheckerService`)**: Mengganti `curl.CURLOPT_IPRESOLVE` menjadi `force_ip_resolve => 'v4'` sesuai standar Guzzle agar tidak melempar pengecualian pada permintaan HTTP langsung.

## [1.7.3] - 2026-12-08

### Diperbaiki
- **Peringkasan Copy Publik & Resolusi IPv4 Blogger (`index.blade.php`, `show.blade.php`, `UptimeCheckerService`)**: Meringkas label kartu ringkasan, header tabel, dan metrik detail agar lebih padat, serta memaksa resolusi IPv4 (`CURL_IPRESOLVE_V4` dan `gethostbyname`) pada pengecekan HTTP serta SSL agar domain dual-stack seperti Blogger tidak timeout di IPv6.

## [1.7.2] - 2026-12-07

### Diperbaiki
- **Sticky Footer, Info Versi, dan Aksesibilitas Header (`public.blade.php`)**: Menjadikan footer menempel di bagian bawah layar saat konten pendek (`flex flex-col` dan `flex-1`), menampilkan versi aplikasi serta tautan resmi `sinjaikab.go.id` di footer, dan menyinkronkan atribut `aria-pressed` pada tombol toggle tema.

## [1.7.1] - 2026-12-07

### Diperbaiki
- **Responsivitas Mobile, Tablet, dan Layar Besar (`index.blade.php`, `show.blade.php`, `status-badge.blade.php`, `tailwind-id.blade.php`, `PublicStatusController`)**:
  - Menyesuaikan tinggi chip filter aktif (`h-10 sm:h-8`), tombol banner global (`w-full sm:w-auto`), ukuran angka metrik (`text-xl sm:text-2xl`), `whitespace-nowrap` pada badge status, serta indikator halaman pagination mobile (`Halaman X dari Y`).
  - Mengaktifkan grid kartu 2 kolom pada tablet (`md:grid-cols-2 lg:hidden`) agar `SSL` dan `Artikel 30 Hari` tetap terlihat tanpa scroll horizontal, serta menambahkan `sm:flex-wrap` pada pagination.
  - Memperlebar koordinat grafik latensi SVG ke `viewBox="0 0 1200 180"` (`h-44`) dan menjadikan heartbeat bar fleksibel (`sm:flex-nowrap`, `sm:flex-1`) agar terbentang penuh sejajar kiri-kanan di layar besar.

## [1.7.0] - 2026-12-07

### Ditambahkan
- **Banner Status Global & Kartu KPI Klik-Cepat (`index.blade.php`)**: Menambahkan banner ringkasan kondisi global di bagian atas portal lengkap dengan tombol cepat (`Lihat Gangguan` atau `Lihat Website Lambat`), serta menjadikan kartu `Status Online` dan `Perlu Perhatian` dapat diklik langsung untuk memfilter daftar.
- **Indikator Chip Filter Aktif (`index.blade.php`)**: Menampilkan chip untuk setiap filter yang sedang aktif (`Kategori`, `Platform`, `Status`, `Urutan`, `Pencarian`) dengan tombol hapus per filter.
- **Grafik Tren Latensi SVG & Heartbeat Bar 3-Status (`PublicStatusController`, `show.blade.php`)**: Menambahkan visualisasi grafik tren latensi pemeriksaan terakhir beserta statistik `Minimum`, `Rata-rata`, `Maksimum` 24 jam dan garis ambang lambat `4000 ms`, serta membedakan status `Online`, `Lambat`, dan `Gangguan` pada heartbeat bar dan tabel riwayat pemeriksaan.

### Diubah
- **Standarisasi Copywriting Portal Publik (`index.blade.php`, `show.blade.php`)**: Menghilangkan duplikasi waktu pembaruan, menyeragamkan istilah `Artikel` dan `Pemeriksaan`, serta merapikan teks tampilan kosong.

## [1.6.1] - 2026-12-06

### Diubah
- **Perapian Bilah Filter Portal Publik (`index.blade.php`)**: Menonaktifkan auto-submit pada dropdown `platform`, `status`, dan `sort` agar tombol `Filter` menjadi aksi pengiriman utama, serta memperlebar area tombol `Filter` dan `Reset` menjadi `lg:col-span-3` dengan lebar seimbang.

## [1.6.0] - 2026-12-06

### Ditambahkan
- **Filter Platform, Pengurutan, dan Pagination Portal Publik (`PublicStatusController`, `index.blade.php`, `tailwind-id.blade.php`)**: Menambahkan dropdown filter `Semua Platform`, opsi pengurutan (`Urutan Status`, `Latensi Tercepat`, `Latensi Terlambat`, `Berita Terbanyak`, `Nama A sampai Z`) dengan pengiriman form otomatis saat dipilih, pagination `25` website per halaman berbahasa Indonesia, serta `noindex, follow` saat filter/pengurutan/halaman aktif.
- **Detail Penerbit SSL dan Berita Terakhir (`show.blade.php`)**: Menampilkan `ssl_issuer` dan tanggal berakhir sertifikat `ssl_expires_at` pada kartu SSL serta tanggal berita terakhir `latest_post_at` pada bagian riwayat pemeriksaan.
- **Komponen Lencana Status Reusable (`x-status-badge`)**: Mengekstrak rendering status website ke `resources/views/components/status-badge.blade.php`.

### Diubah
- **Paritas Data Ponsel dan Konsistensi Peringatan SSL (`index.blade.php`, `show.blade.php`)**: Menambahkan metrik `Berita 30 Hari` pada tampilan kartu ponsel serta menyeragamkan sorotan warna peringatan sisa masa aktif SSL `<= 14 hari` di seluruh tampilan.

## [1.5.0] - 2026-12-06

### Ditambahkan
- **Integrasi Sinkronisasi Domain dari Sinjai Emails (`SinjaiEmailsSyncService`)**: Menambahkan integrasi API Gateway `GET /api/v1/websites` dari `sinjai-emails`, perintah `pantau:sync-domains` yang terjadwal harian pukul `04:00`, serta konfigurasi `SINJAI_EMAILS_API_URL` dan `SINJAI_EMAILS_API_TOKEN`.

## [1.4.3] - 2026-12-06

### Ditambahkan
- **Sinkronisasi Artikel `sitemap.xml` untuk `CMS OPD` (`TelemetrySyncService`)**: Menambahkan pembacaan artikel 30 hari terakhir dari `sitemap.xml` pada portal `CMS OPD` yang mencantumkan URL berita (seperti `dukcapil.sinjaikab.go.id`).

## [1.4.2] - 2026-12-06

### Ditambahkan
- **Fallback WordPress REST Route dan RSS Feed (`TelemetrySyncService`)**: Menambahkan fallback `/?rest_route=/wp/v2/posts` serta parser XML RSS `/feed/` dan validasi JSON list untuk sinkronisasi artikel WordPress.

## [1.4.1] - 2026-12-06

### Diubah
- **Optimasi Sinkronisasi Telemetri (`TelemetrySyncService`, `routes/console.php`)**: Melewati website berstatus `offline` dan platform non-telemetri (`SIDEKA-NG`, `MANDIRI`, `CMS OPD`) agar `pantau:sync-telemetry` hanya menghubungi platform yang mendukung (`WordPress`, `Blogger`, `CMS Desa`, `CMS Kelurahan`, `CMS Kecamatan`).

## [1.4.0] - 2026-12-06

### Ditambahkan
- **Sinkronisasi Artikel WordPress & Blogger (`TelemetrySyncService`)**: Menambahkan pembacaan total artikel, tanggal publikasi terakhir, dan jumlah artikel 30 hari terakhir melalui WordPress REST API (`/wp-json/wp/v2/posts`) dan feed JSON Blogger (`/feeds/posts/default`).

## [1.3.0] - 2026-12-06

### Ditambahkan
- **Informasi Platform Website**: Menambahkan kolom `platform` pada tabel `websites`, pencarian berdasarkan platform di `PublicStatusController`, serta tampilan platform di `index.blade.php` dan `show.blade.php`.

## [1.2.1] - 2026-12-06

### Diperbaiki
- **Pemeriksaan Sertifikat SSL Berbasis SNI (`UptimeCheckerService`)**: Menambahkan opsi `SNI_enabled` dan `peer_name` pada `stream_context_create` agar Apache mengembalikan sertifikat sesuai domain target, serta mengulang cek SSL bila `ssl_days_left` masih `null`.

## [1.2.0] - 2026-12-06

### Ditambahkan
- **Dukungan Status `Dilindungi WAF`**: Menambahkan kolom `is_waf_protected` pada tabel `websites`, penanganan respons `HTTP 503` WAF pada `UptimeCheckerService`, serta filter dan badge `Dilindungi WAF` pada portal publik (`PublicStatusController`, `index.blade.php`, `show.blade.php`).

## [1.1.10] - 2026-12-06

### Diperbaiki
- **Format Bulan Indonesia & Tampilan Non-Telemetri**: Menambahkan `locale('id')` pada seluruh tampilan tanggal di `index.blade.php` dan `show.blade.php`, mengubah default `locale` di `config/app.php` ke `id`, serta menampilkan `-` untuk kolom berita pada website yang tidak memiliki endpoint telemetri.

## [1.1.9] - 2026-12-06

### Diperbaiki
- **Struktur Notifikasi Telegram**: Memisahkan kembali bagian header, isi, dan footer 2 baris pada `CsirtIncidentNotification`.

## [1.1.8] - 2026-12-06

### Diperbaiki
- **Header & Notifikasi Telegram Ringkas**: Mengubah subjudul di samping logo menjadi `Monitoring Website` pada `public.blade.php` serta meringkas format pesan Telegram menjadi 3 baris padat pada `CsirtIncidentNotification`, `UptimeCheckerService`, dan `TelemetrySyncService`.

## [1.1.7] - 2026-12-05

### Diperbaiki
- **Notifikasi Telegram & Stabilitas Uptime**: Menambahkan HTML escaping, ikon `✅` pemulihan, footer ringkas `WebMon Sinjai`, format bulan Indonesia (`locale('id')`), pencegahan spam 2 jam pada `TelemetrySyncService`, serta menaikkan `connectTimeout` (10 detik), `timeout` (15 detik), dan ambang gagal beruntun (3x) di `UptimeCheckerService` untuk mencegah false-positive pada website Blogger.
- **Meta Tag & Judul**: Menambahkan `og:image:type`, `og:image:alt`, `twitter:image:alt`, mempersingkat `<title>` halaman utama (`WebMon Sinjai — Monitoring Website`) dan `meta_description`, serta menyamakan pemisah `—` di halaman detail.
- **Data Awal OPD**: Memperbaiki `WebsiteSeeder` dari `diskominfo.sinjaikab.go.id` menjadi `dkip.sinjaikab.go.id`.

## [1.1.6] - 2026-12-05

### Ditambahkan
- **Meta Tag Dinamis, Sitemap, dan Robots**: Menambahkan `meta_description`, `canonical`, dan `meta_robots` dinamis (`noindex, follow` pada hasil filter), `JSON-LD` (`WebSite` dan `GovernmentOrganization`), `SitemapController` (`/sitemap.xml`), serta pembaruan `public/robots.txt`.

### Diubah
- **Branding WebMon Sinjai**: Mengubah nama aplikasi menjadi `WebMon Sinjai` (`Monitoring Website Pemerintah Kabupaten Sinjai`), menyeragamkan entitas pengelola `Diskominfo-SP Kabupaten Sinjai`, serta memperbarui warna aksen antarmuka dan `theme-color` ke palet biru resmi (`#2563eb`).

## [1.1.5] - 2026-12-05

### Diperbaiki
- **Responsivitas Mobile dan Tablet**: Menambahkan tata letak ringkasan vertikal pada layar ponsel, gulir horizontal tab kategori, grid filter `md:grid-cols-12`, serta header responsif pada `public.blade.php`, `index.blade.php`, dan `show.blade.php`.
- **Footer Portal Publik**: Menambahkan identitas `Diskominfo-SP` pada footer `public.blade.php`.

## [1.1.4] - 2026-12-05

### Ditambahkan
- **Pengalih Tema Terang dan Gelap**: Menambahkan dukungan *light* dan *dark mode* berbasis class `.dark` dengan penyimpanan preferensi pada `localStorage` dan tombol pengalih di header.
- **Logo dan Meta Preview Sosial**: Memasang `public/logo.png` pada header dan favicon serta `public/meta.png` pada tag Open Graph dan Twitter Card.

### Diubah
- **Filter Portal Publik**: Menghapus filter wilayah pada `PublicStatusController` dan `index.blade.php` serta menyesuaikan placeholder pencarian dengan data riil (`tompobulu.desa.id, Inspektorat Daerah`).

## [1.1.3] - 2026-12-05

### Diperbaiki
- **Perapian Dropdown Filter Portal Publik**: Menyeragamkan gaya `select` dengan ikon panah konsisten dan memfilter pilihan wilayah sesuai kategori aktif.

## [1.1.2] - 2026-12-05

### Ditambahkan
- **Dukungan Status `Belum Aktif` pada Portal Publik**: Menampilkan domain desa yang belum teregistrasi (`current_status = unregistered`, `is_active = false`) di portal status publik tanpa membebani penjadwalan ping HTTP berkala.

## [1.1.1] - 2026-12-05

### Dihapus
- **Panel Admin Filament**: Menghapus seluruh halaman admin (`/admin`), `AdminPanelProvider`, serta tombol login dari tata letak publik sehingga aplikasi berfokus penuh sebagai portal status publik.

## [1.1.0] - 2026-12-05

### Ditambahkan
- **Portal Status Publik (`/`) & Riwayat Uptime (`/status/{slug}`)**: Halaman status terbuka dengan ringkasan KPI, filter kategori (OPD, Kecamatan, Kelurahan, Desa), filter wilayah, pencarian domain/instansi, status koneksi, latensi, masa aktif SSL, dan keaktifan berita 30 hari terakhir tanpa mengekspos data sensitif internal.
- **Pengecekan Uptime Paralel & Best Practice Scheduler**: `UptimeCheckerService::checkBatch()` menggunakan `Http::pool()` paralel, ambang 2x gagal beruntun sebelum mengirim alert Down, pemeriksaan SSL terjadwal harian, serta perintah `pantau:prune-logs` untuk memangkas log lebih dari 30 hari.
- **Data Awal 13 Kelurahan & 7 Desa**: Pembaruan `WebsiteSeeder` dengan seluruh domain kelurahan dari `cms-kelurahan` dan desa dari `cms-desa`.

### Diubah
- **Identitas & Branding Aplikasi**: Mengubah nama aplikasi menjadi **Monitoring Website Pemkab Sinjai** (`webmon.sinjaikab.go.id`), panel admin Filament, User-Agent crawler, serta footer notifikasi Telegram.

## [1.0.0] - 2026-10-11

### Ditambahkan
- **Autentikasi Login Berbasis Username Tanpa Email**:
  - Menambahkan halaman kustom `App\Filament\Pages\Auth\Login` untuk autentikasi menggunakan `username` dan kata sandi tanpa kolom email.
  - Memperbarui skema tabel `users` dengan kolom `username` unik dan membuat kolom `email` bersifat opsional/nullable.
  - Menambahkan pengujian otomatis `test_can_login_with_username` pada `WebsiteMonitoringTest`.
- **Inisialisasi Sistem Pemantauan Terpusat (PANTAU WEB)**:
  - Dibangun menggunakan **Laravel 12** dan panel admin **Filament v5** dengan tema warna Emerald.
  - Dirancang khusus untuk subdomain pemantauan Pemerintah Kabupaten Sinjai (`pantau.sinjaikab.go.id`).
- **Dukungan Monitoring Multi-Entitas Pemerintah Daerah**:
  - Model `Website` dengan pengelompokan 4 kategori hierarki:
    - **OPD** (Dinas, Badan, RSUD)
    - **Kecamatan** (Kantor Kecamatan)
    - **Kelurahan** (Kantor Kelurahan)
    - **Desa** (Pemerintah Desa)
- **Layanan Pemantauan Uptime & Keamanan SSL**:
  - `UptimeCheckerService` untuk pemeriksaan HTTP status code, latensi akses (ms), dan masa berlaku sertifikat SSL (*SSL Expiry countdown*) melalui soket OpenSSL.
  - Deteksi otomatis situs *down* dan peringatan sertifikat SSL yang mendekati masa kedaluwarsa (< 14 hari).
- **Layanan Telemetri Mendalam (White-box Monitoring)**:
  - `TelemetrySyncService` untuk menarik data status backup basis data Spatie (lokal & Google Drive), versi CMS Desa/Laravel/PHP, keaktifan postingan 30 hari terakhir, layanan warga, dan deteksi kerentanan `APP_DEBUG` aktif di lingkungan production.
  - Peringatan otomatis jika pencadangan database tertunda/terlambat lebih dari 28 jam.
- **Integrasi Peringatan Insiden Siber via Telegram Bot**:
  - Notifikasi Telegram instan (`CsirtIncidentNotification`) dengan footer resmi `CSIRT-SINJAIKAB • Tim Tanggap Insiden Siber Kabupaten Sinjai` dan waktu berformat WITA.
- **Antarmuka Panel Admin Filament**:
  - `WebsiteResource` dengan visualisasi status badge dinamis (*Online*, *Lambat*, *Down*), indikator sisa hari SSL, status backup, serta aksi cepat (*Ping Uptime*, *Sync Telemetry*, *Buka Web*).
  - Filter pencarian berdasarkan Kategori Instansi (OPD, Kecamatan, Kelurahan, Desa), Status Akses, dan Status Backup.
  - Widget ringkasan statistik `StatsOverviewWidget` (Total Domain, Tingkat Ketersediaan, Peringatan Aktif, Latensi).
  - Widget log peringatan terkini `LatestAlertsWidget` dengan tombol *Tandai Selesai*.
- **Otomasi Scheduler & Perintah Artisan**:
  - `php artisan pantau:check-uptime` terjadwal setiap 5 menit.
  - `php artisan pantau:sync-telemetry` terjadwal setiap 2 jam.
- **Pengujian Otomatis (Feature & Unit Tests)**:
  - Pengujian ketersediaan panel admin, verifikasi status HTTP uptime, peringatan downtime, sinkronisasi payload telemetri, dan dispatch notifikasi insiden Telegram.
