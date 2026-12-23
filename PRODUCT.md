# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Tim internal Diskominfo-SP dan CSIRT Kabupaten Sinjai memantau server, insiden gangguan, sertifikat SSL, serta keaktifan website OPD, Kecamatan, Kelurahan, dan Desa. Tim mengecek status dari ponsel di lapangan atau desktop saat menangani gangguan.

## Product Purpose

WebMon Sinjai menampilkan status ketersediaan, latensi, masa berlaku SSL, dan riwayat pemeriksaan 24 jam sampai 30 hari untuk website resmi Pemerintah Kabupaten Sinjai. Ukur keberhasilan dari kecepatan tim menemukan situs `offline`, `degraded`, atau ber-SSL hampir habis tanpa membuka situs satu per satu.

## Positioning

Portal status lokal untuk ekosistem `sinjaikab.go.id` dan `*.desa.id`. Aplikasi ini menggabungkan cek HTTP paralel, inspeksi SSL, deteksi WAF, dan telemetri publikasi CMS dalam satu tampilan publik read-only.

## Operating Context

- Cron menjalankan `pantau:check-uptime`, `pantau:sync-telemetry`, `pantau:check-hostinger --all`, dan `pantau:prune-logs`.
- Tim membuka portal dari ponsel maupun desktop di jaringan kantor atau seluler.
- Portal dan notifikasi menampilkan waktu dalam zona `Asia/Makassar` (WITA) dengan format tanggal Indonesia.

## Capabilities and Constraints

- Portal publik bersifat **read-only** tanpa login atau panel `/admin` (`GET /admin` mengembalikan 404).
- Sembunyikan data internal sensitif (`api_key`, `cms_version`, `backup_status`, `total_citizens`) dari HTML dan respons HTTP publik.
- Fitur aktif: cek HTTP paralel dan latensi, cek SSL, deteksi WAF, sinkronisasi telemetri CMS, peringatan masa berlaku Hostinger ke Telegram, notifikasi insiden CSIRT ke Telegram, sitemap XML dinamis, dan pemangkasan log lebih dari 30 hari.
- Keputusan terbuka: tim mempertahankan triase terpusat di Telegram atau menambah panel admin internal (`filament/filament` terpasang di `composer.json`, tetapi belum ada panel terdaftar).

## Brand Commitments

- Nama resmi: **WebMon Sinjai**, dikelola **Diskominfo-SP Kabupaten Sinjai** (`https://webmon.sinjaikab.go.id`).
- Bahasa antarmuka, notifikasi, dan dokumentasi: bahasa Indonesia baku.
- Aset identitas resmi: logo Pemerintah Kabupaten Sinjai (`public/logo.png`, `public/logo-sm.webp`), favicon multi-size (`public/favicon.ico`), dan gambar pratinjau sosial (`public/meta.png`).

## Evidence on Hand

- Aplikasi Laravel 13 melayani rute `/` (`status.index`), `/status/{website:slug}` (`status.show`), dan `/sitemap.xml`.
- Aset publik: `public/logo.png` (512×512), `public/logo-sm.webp` (96×96), `public/favicon.ico` (16/32/48), `public/meta.png` (1640×924), `public/robots.txt`.
- Pengujian fitur: `tests/Feature/PublicStatusPortalTest.php` dan `tests/Feature/WebsiteMonitoringTest.php`.
- Data yang tidak tersedia (jangan buat rekaan di tampilan publik): testimoni, SLA kontraktual resmi, harga, lisensi, dan peringkat eksternal.

## Product Principles

1. Tampilkan situs bermasalah (`offline`, `degraded`, SSL hampir habis atau kedaluwarsa) lebih dulu daripada elemen dekoratif.
2. Pisahkan data status publik dari telemetri internal sensitif di tiap halaman dan API baru.
3. Jaga keterbacaan di layar ponsel sempit dan koneksi seluler lambat.
4. Gunakan istilah status dan format waktu WITA yang sama di portal dan notifikasi Telegram.

## Accessibility & Inclusion

- Target standar: **WCAG AA** (kontras teks >= 4.5:1, fokus keyboard jelas, skip-link, label ARIA pada kontrol dan grafik).
- Target sentuh `40–44px` di mobile/tablet, tidak bergantung pada hover, dan teks `<input>`/`<select>` minimal `16px` di mobile untuk mencegah auto-zoom iOS.
- Hormati preferensi mode terang/gelap dan `prefers-reduced-motion`.
