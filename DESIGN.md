---
name: WebMon Sinjai
description: Portal pemantauan ketersediaan, latensi, SSL, dan keaktifan website Pemerintah Kabupaten Sinjai.
colors:
  civic-cobalt: "oklch(54.6% 0.245 262.881)"
  civic-cobalt-hover: "oklch(48.8% 0.243 264.376)"
  civic-cobalt-dark: "oklch(70.7% 0.165 254.624)"
  online-emerald: "oklch(59.6% 0.145 163.225)"
  online-emerald-tint: "oklch(95% 0.052 163.051)"
  online-emerald-ink: "oklch(43.2% 0.095 166.913)"
  waf-sky-tint: "oklch(95.1% 0.026 236.824)"
  waf-sky-ink: "oklch(44.3% 0.11 240.79)"
  degraded-amber: "oklch(76.9% 0.188 70.08)"
  degraded-amber-tint: "oklch(96.2% 0.059 95.617)"
  degraded-amber-ink: "oklch(47.3% 0.137 46.201)"
  offline-rose: "oklch(58.6% 0.253 17.585)"
  offline-rose-tint: "oklch(94.1% 0.03 12.58)"
  offline-rose-ink: "oklch(45.5% 0.188 13.697)"
  canvas-light: "oklch(98.4% 0.003 247.858)"
  surface-light: "#ffffff"
  hairline-light: "oklch(92.9% 0.013 255.508)"
  control-border-light: "oklch(86.9% 0.022 252.894)"
  ink-muted-light: "oklch(55.4% 0.046 257.417)"
  ink-secondary-light: "oklch(37.2% 0.044 257.287)"
  ink-primary-light: "oklch(20.8% 0.042 265.755)"
  canvas-dark: "oklch(12.9% 0.042 264.695)"
  surface-dark: "oklch(20.8% 0.042 265.755)"
  hairline-dark: "oklch(27.9% 0.041 260.031)"
  control-border-dark: "oklch(37.2% 0.044 257.287)"
  ink-muted-dark: "oklch(70.4% 0.04 256.788)"
  ink-secondary-dark: "oklch(92.9% 0.013 255.508)"
  ink-primary-dark: "#ffffff"
typography:
  headline:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.25rem, 1.1rem + 0.6vw, 1.5rem)"
    fontWeight: 700
    lineHeight: 1.33
    letterSpacing: "normal"
  kpi:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.125rem, 1rem + 0.6vw, 1.5rem)"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "normal"
  title:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.5
    letterSpacing: "normal"
  body:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.43
    letterSpacing: "normal"
  label:
    fontFamily: "'Instrument Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: 1.33
    letterSpacing: "normal"
rounded:
  sm: "2px"
  md: "8px"
  lg: "12px"
  full: "9999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  base: "16px"
  lg: "24px"
  xl: "32px"
  section: "48px"
components:
  button-primary:
    backgroundColor: "{colors.civic-cobalt}"
    textColor: "{colors.ink-primary-dark}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "44px"
  button-primary-hover:
    backgroundColor: "{colors.civic-cobalt-hover}"
  button-secondary:
    backgroundColor: "{colors.surface-light}"
    textColor: "{colors.ink-secondary-light}"
    rounded: "{rounded.md}"
    padding: "0 16px"
    height: "44px"
  badge-online:
    backgroundColor: "{colors.online-emerald-tint}"
    textColor: "{colors.online-emerald-ink}"
    rounded: "{rounded.full}"
    padding: "4px 10px"
  badge-waf:
    backgroundColor: "{colors.waf-sky-tint}"
    textColor: "{colors.waf-sky-ink}"
    rounded: "{rounded.full}"
    padding: "4px 10px"
  badge-degraded:
    backgroundColor: "{colors.degraded-amber-tint}"
    textColor: "{colors.degraded-amber-ink}"
    rounded: "{rounded.full}"
    padding: "4px 10px"
  badge-offline:
    backgroundColor: "{colors.offline-rose-tint}"
    textColor: "{colors.offline-rose-ink}"
    rounded: "{rounded.full}"
    padding: "4px 10px"
  card:
    backgroundColor: "{colors.surface-light}"
    textColor: "{colors.ink-primary-light}"
    rounded: "{rounded.lg}"
    padding: "16px"
  input-field:
    backgroundColor: "{colors.surface-light}"
    textColor: "{colors.ink-primary-light}"
    rounded: "{rounded.md}"
    padding: "0 12px"
    height: "44px"
---

# Design System: WebMon Sinjai

## Overview

**Creative North Star: "The Municipal Status Ledger"**

WebMon Sinjai berfungsi sebagai buku catatan status layanan digital Pemerintah Kabupaten Sinjai. Setiap halaman membantu tim Diskominfo-SP dan CSIRT memindai insiden dari ponsel di lapangan atau desktop kantor.

Sistem memakai warna kromatik hanya untuk membedakan aksi utama dan status kesehatan situs (`online`, `waf_protected`, `degraded`, `offline`, `unregistered`). Mode terang dan gelap berjalan lewat kelas `.dark` dan `color-scheme`. View Transitions API menjalankan transisi tema singkat dan mematikannya saat `prefers-reduced-motion` aktif.

**Key Characteristics:**
- **Fokus data:** hierarki bertumpu pada bobot huruf, ruang lega, dan kontras tinggi.
- **Sinyal status terdisiplin:** slate netral mengisi kanvas; aksen semantik hanya muncul pada status, peringatan SSL, grafik latensi, dan tombol utama.
- **Datar berbatas garis tipis:** kartu, tabel, dan kontrol memakai border hairline 1px.
- **Siap perangkat lapangan:** teks kontrol mencegah auto-zoom iOS, target sentuh berukuran 40–44px di ponsel/tablet, dan padding menghormati notch/home indicator.

## Colors

Palet memakai warna Tailwind v4 dalam ruang `oklch(...)` (normatif di frontmatter). Slate dingin mengisi latar dan teks; lima warna peran menandai aksi dan status.

### Primary
- **Civic Cobalt** (`civic-cobalt`): tombol aksi utama (`Terapkan`, `Buka Website`, `Hapus Filter`), tab kategori aktif, nomor paginasi aktif, garis grafik tren latensi mode terang, dan focus ring keyboard.
- **Civic Cobalt Hover** (`civic-cobalt-hover`): state hover tombol utama dan latar penghitung pada tab kategori aktif.
- **Civic Cobalt Dark** (`civic-cobalt-dark`): garis dan titik grafik tren latensi mode gelap.

### Secondary
- **Online Emerald** (`online-emerald`, `online-emerald-tint`, `online-emerald-ink`): banner status normal, angka KPI `Online`, bar riwayat sehat, dan lencana `Online`. Mode gelap meredam latar dan tintanya.
- **WAF Sky** (`waf-sky-tint`, `waf-sky-ink`): lencana `Dilindungi WAF` untuk situs aktif di balik firewall aplikasi.

### Tertiary
- **Degraded Amber** (`degraded-amber`, `degraded-amber-tint`, `degraded-amber-ink`): situs lambat (`> 4000 ms`), garis ambang lambat grafik SVG, dan peringatan SSL tersisa 14 hari atau kurang.
- **Offline Rose** (`offline-rose`, `offline-rose-tint`, `offline-rose-ink`): situs gangguan, angka KPI `Perlu Perhatian`, bar/titik riwayat gagal, dan SSL kedaluwarsa (`< 0 hari`).

### Neutral
- **Canvas Light / Dark** (`canvas-light`, `canvas-dark`): latar halaman. Padanan hex (`#f8fafc` / `#020617`) mengisi `<meta name="theme-color">`.
- **Surface Light / Dark** (`surface-light`, `surface-dark`): latar header, footer, kartu KPI, panel filter, kartu daftar, dan tabel data.
- **Hairline Light / Dark** (`hairline-light`, `hairline-dark`): batas kartu, header/footer, pemisah baris tabel, dan garis grid grafik SVG.
- **Control Border Light / Dark** (`control-border-light`, `control-border-dark`): tepi input, `<select>`, tombol sekunder, dan kontrol paginasi.
- **Ink Primary / Secondary / Muted**: tiga tingkat kontras untuk judul/angka KPI, isi tabel/kontrol, dan metadata sekunder (domain, waktu pemeriksaan, label kartu).

### Named Rules
**The Quiet Canvas Rule.** Latar dan wadah data memakai slate netral; warna semantik di luar banner status global hanya menandai nilai status dan aksi.

**The Single Meaning Rule.** Tiap warna status membawa satu arti di seluruh portal: hijau = online, biru muda = WAF, kuning = lambat atau SSL ≤ 14 hari, merah = gangguan atau SSL kedaluwarsa, biru tua = interaksi utama.

## Typography

**Display & Body Font:** `Instrument Sans` (self-hosted lewat `laravel-vite-plugin/fonts` dengan bobot 400, 500, 600, dan 700), fallback `ui-sans-serif, system-ui, sans-serif`.
**Label/Mono Font:** Tidak ada monospace terpisah. Angka latensi, kode HTTP, dan tanggal memakai keluarga yang sama dengan `tabular-nums`.

**Character:** Sans-serif geometris-humanis yang jelas terbaca pada ukuran kecil di tabel status, label filter, dan layar ponsel sempit.

### Hierarchy
- **Headline** (`headline`, bobot 700, 20px–24px): judul `<h1>` halaman detail dan nama aplikasi di header.
- **KPI** (`kpi`, bobot 700, 18px–24px): nilai metrik utama di kartu ringkasan dan detail (`break-words` pada `Masa Aktif SSL`).
- **Title** (`title`, bobot 600, 16px): judul sub-bagian (`Tren Latensi`, `Riwayat Pemeriksaan`).
- **Body** (`body`, bobot 400, 14px; **16px pada `<input>` dan `<select>` di mobile**): baris tabel, label tombol, dan isi formulir.
- **Label** (`label`, bobot 500–600, 12px): label KPI, header tabel (`uppercase`, tracking `0.025em`), lencana status, teks bantu, dan footer.

### Named Rules
**The Mobile 16px Floor Rule.** Semua `<input>` dan `<select>` memakai minimal 16px di bawah `640px` untuk mencegah auto-zoom iOS Safari, lalu turun ke 14px pada `sm+`.

## Layout

Kontainer utama terpusat di `max-w-7xl` (`1280px`). Utility `.safe-px` mengatur padding horizontal yang menghormati notch (`16px` mobile, `24px` pada `640px+`, `32px` pada `1024px+`). Utility `.safe-pb` memberi ruang bawah footer (`max(1.5rem, env(safe-area-inset-bottom))`). Utility `.safe-bleed` meluaskan tab kategori mobile ke tepi layar dengan `scroll-padding` selaras safe-area.

**Breakpoint adaptif:**
- **Mobile (`< 640px`):** kartu KPI 2×2; tab kategori swipe horizontal dengan `snap-x snap-mandatory`; form filter 1 kolom; daftar website 1 kolom kartu; riwayat pemeriksaan detail berupa baris kartu ringkas; paginasi grid 3 kolom (`Sebelumnya`, `X / Y`, `Berikutnya`).
- **Small tablet (`640px–767px`):** form filter 2 kolom (pencarian memenuhi baris pertama); tab kategori membungkus; grafik SVG tanpa lebar minimum; tabel riwayat detail aktif.
- **Tablet (`768px–1023px`):** kartu KPI 4 kolom (`md:grid-cols-4`); daftar website grid 2 kolom (`last:odd:md:col-span-2` menutup slot kosong halaman ganjil); paginasi setinggi `40px`.
- **Desktop (`1024px+`):** form filter 1 baris dalam grid 12 kolom (`3 + 2 + 2 + 2 + 3`); tabel 7 kolom penuh (`px-3` pada `1024px–1279px`, `px-4` pada `1280px+`); kontrol `40px` (`36px` pada paginasi).
- **Print (`@media print`):** latar dipaksa putih dengan teks gelap; kontrol interaktif (`print:hidden`) disembunyikan; `break-inside: avoid` menahan potongan baris dan kartu.

## Elevation & Depth

Permukaan aplikasi **datar**. Kedalaman muncul dari selisih warna kanvas (`canvas-light`/`canvas-dark`), permukaan kartu (`surface-light`/`surface-dark`), dan batas hairline 1px (`hairline-light`/`hairline-dark`).

Shadow halus (`0 1px 2px 0 rgb(0 0 0 / 0.05)`) hanya muncul pada tombol CTA putih di banner status global. Skip-link memakai shadow saat fokus keyboard.

### Named Rules
**The Flat-By-Default Rule.** Pilih satu pemisah per permukaan: border 1px atau bayangan tipis. Jangan tumpuk keduanya pada kartu data.

## Shapes

Radius sudut membulat seragam:
- **Kecil (`sm`, `2px`):** segmen batang pada bar riwayat pemeriksaan (48 segmen).
- **Sedang (`md`, `8px`):** tombol, input pencarian, `<select>`, tab kategori, dan tombol paginasi.
- **Besar (`lg`, `12px`):** banner status global, kartu KPI, panel filter, kontainer daftar/tabel, panel grafik latensi, dan panel riwayat.
- **Pil penuh (`full`, `9999px`):** lencana `<x-status-badge>`, chip filter aktif, dan penghitung tab kategori.

## Components

### Buttons
- **Shape:** sudut sedang (`8px`).
- **Primary:** latar `civic-cobalt`, teks putih, bobot 500, tinggi `44px` di mobile (`40px` di `sm+`), padding horizontal `16px` (`10px–12px` di baris tabel desktop).
- **Secondary:** latar `surface-light`/`surface-dark`, border 1px `control-border-light`/`control-border-dark`, teks `ink-secondary-light`/`ink-secondary-dark`, tinggi setara tombol utama.
- **Hover / Focus:** hover menggelapkan tombol utama ke `civic-cobalt-hover` dan memberi tint slate tipis pada tombol sekunder; fokus keyboard menampilkan ring 2px `civic-cobalt`. Tombol ikon tema (`44×44px`) menyusut ke `scale(0.96)` saat ditekan.

### Chips & Status Badges
- **Status Badge (`<x-status-badge>`):** pil penuh (`9999px`), menerima `status` dan `size` (`sm` 12px atau `md` 14px), merender 5 status baku (`online`, `waf_protected`, `degraded`, `offline`, `unregistered`).
- **Active Filter Chip:** pil penuh berborder 1px `hairline-light`/`hairline-dark`, latar slate lembut, `min-h-10 max-w-full py-1.5` di mobile (`h-9` di `sm+`), label `break-words`, dan tanda `×` dekoratif (`aria-hidden="true"`).

### Cards / Containers
- **Corner Style:** sudut besar (`12px`).
- **Background:** `surface-light` / `surface-dark`.
- **Shadow Strategy:** datar tanpa bayangan.
- **Border:** 1px solid `hairline-light` / `hairline-dark`.
- **Internal Padding:** `14px` di mobile dan `16px` di `sm+` untuk kartu KPI; `16px` untuk panel filter, grafik, dan kartu website mobile.

### Inputs / Fields
- **Style:** sudut sedang (`8px`), border 1px `control-border-light` / `control-border-dark`, latar putih (`slate-800` di mode gelap), tinggi `44px` di mobile (`40px` di `sm+`), padding `12px` (`36px` kanan pada `<select>` untuk ikon chevron SVG).
- **Focus:** border dan ring 2px `civic-cobalt`.

### Navigation
- **Header:** bilah datar berborder bawah 1px, logo Kab. Sinjai (`<picture>` WebP `96×96` + fallback PNG), nama dan subjudul `truncate`, serta tombol `Mode gelap` `44×44px`.
- **Category Tabs:** tab kategori (`Semua`, `OPD`, `Kecamatan`, `Kelurahan`, `Desa`) dengan penghitung angka; tab aktif memakai `civic-cobalt` dan `aria-current="page"`.
- **Pagination:** navigasi berbahasa Indonesia dengan `aria-disabled="true"` pada kontrol nonaktif dan `aria-current="page"` pada halaman aktif.

### Signature Components: Banner Status Global & Bar Riwayat Pemeriksaan
- **Banner Status Global:** panel atas beranda yang merangkum kondisi ekosistem (`normal`, `lambat`, atau `gangguan`), waktu pembaruan terakhir WITA, dan tombol pintas saat gangguan atau lambat terdeteksi.
- **Bar Riwayat Pemeriksaan:** 48 segmen vertikal (`2px` radius) berwarna hijau/kuning/merah lengkap tooltip waktu, status, latensi, serta `role="img"` + `aria-label` untuk pembaca layar.

## Do's and Don'ts

### Do:
- **Do** pakai `<x-status-badge>` untuk tiap label status.
- **Do** jaga target sentuh `40–44px` di mobile dan tablet (`h-11 sm:h-10` pada tombol, tab, input, dan `<select>`).
- **Do** pasang `text-base sm:text-sm` pada tiap `<input>` dan `<select>` baru untuk mencegah auto-zoom iOS Safari.
- **Do** format waktu dalam zona `Asia/Makassar` (WITA) memakai `->locale('id')->translatedFormat(...)`.
- **Do** uji perubahan di mode terang, mode gelap, cetak (`@media print`), dan `prefers-reduced-motion`.

### Don't:
- **Don't** tambahkan shadow lebar, glassmorphism, gradien dekoratif, atau tema neon gelap khas SOC klise.
- **Don't** tumpuk border 1px dan drop shadow lebar pada kartu data.
- **Don't** pakai warna status di luar arti bakunya atau tambah varian di luar `online`, `waf_protected`, `degraded`, `offline`, dan `unregistered`.
- **Don't** sembunyikan informasi penting di balik hover atau biarkan tabel memaksa scroll horizontal di `< 640px`.
- **Don't** tambahkan eyebrow atau kicker dekoratif di atas judul bagian.
