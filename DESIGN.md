---
name: "WebMon Sinjai: Harbor Ledger"
description: Portal pemantauan ketersediaan, latensi, SSL, dan keaktifan website Pemerintah Kabupaten Sinjai.
colors:
  marine-teal: "#0f5c6e"
  marine-teal-hover: "#0b4654"
  marine-teal-hover-dark: "#147187"
  marine-teal-ink-dark: "#4eb1c4"
  canvas-light: "#f6f7f5"
  surface-light: "#ffffff"
  surface-subtle-light: "#eff2f0"
  hairline-light: "#dce1df"
  control-border-light: "#c4cdca"
  ink-primary-light: "#10191c"
  ink-secondary-light: "#435359"
  ink-muted-light: "#5b6d74"
  canvas-dark: "#0c1214"
  surface-dark: "#131c1f"
  surface-subtle-dark: "#182428"
  hairline-dark: "#243136"
  control-border-dark: "#33454b"
  ink-primary-dark: "#f1f5f4"
  ink-secondary-dark: "#b6c4c8"
  ink-muted-dark: "#8fa2a8"
  online-emerald: "oklch(59.6% 0.145 163.225)"
  online-emerald-tint: "oklch(97.9% 0.021 166.113)"
  online-emerald-ink: "oklch(43.2% 0.095 166.913)"
  waf-sky-tint: "oklch(97.7% 0.013 236.62)"
  waf-sky-ink: "oklch(44.3% 0.11 240.79)"
  degraded-amber: "oklch(76.9% 0.188 70.08)"
  degraded-amber-tint: "oklch(98.7% 0.022 95.277)"
  degraded-amber-ink: "oklch(47.3% 0.137 46.201)"
  offline-rose: "oklch(58.6% 0.253 17.585)"
  offline-rose-tint: "oklch(96.9% 0.015 12.422)"
  offline-rose-ink: "oklch(45.5% 0.188 13.697)"
typography:
  headline:
    fontFamily: "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.25rem, 1.1rem + 0.6vw, 1.5rem)"
    fontWeight: 700
    lineHeight: 1.33
    letterSpacing: "-0.02em"
  kpi:
    fontFamily: "'JetBrains Mono', ui-monospace, SFMono-Regular, monospace"
    fontSize: "clamp(1.125rem, 1rem + 0.6vw, 1.5rem)"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "normal"
  title:
    fontFamily: "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.5
    letterSpacing: "normal"
  body:
    fontFamily: "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.43
    letterSpacing: "normal"
  telemetry:
    fontFamily: "'JetBrains Mono', ui-monospace, SFMono-Regular, monospace"
    fontSize: "0.75rem"
    fontWeight: 400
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
---

# Design System: WebMon Sinjai (Harbor Ledger)

## Overview

WebMon Sinjai memakai sistem visual **Harbor Ledger**. Portal status Pemerintah Kabupaten Sinjai ini memadukan aksen biru laut dalam (`#0f5c6e`), netral batu mineral hangat, permukaan datar berbatas `1px`, dan tipografi telemetri terpisah untuk pemindaian cepat di ponsel maupun desktop.

`resources/css/app.css` mendefinisikan token warna lewat CSS custom properties (`:root` dan `.dark`) serta `@theme inline` Tailwind v4 (`bg-canvas`, `bg-surface`, `bg-surface-subtle`, `border-hairline`, `border-control`, `text-ink`, `text-ink-secondary`, `text-ink-muted`, `bg-brand`, `hover:bg-brand-hover`, `text-brand-ink`). Kelas `.dark`, `color-scheme`, dan View Transitions API mengatur perpindahan tema terang/gelap, lengkap dengan fallback `.theme-transitioning` dan dukungan `prefers-reduced-motion`.

## Colors

### Brand Accent
- **Marine Teal** (`#0f5c6e`, hover `#0b4654` di mode terang dan `#147187` di mode gelap): tombol aksi utama (`Terapkan`, `Buka Website`, `Hapus Filter`), tab kategori aktif, dan nomor paginasi aktif.
- **Marine Teal Ink** (`#0f5c6e` di mode terang, `#4eb1c4` di mode gelap): garis grafik tren latensi, fokus keyboard, dan hover tautan footer.

### Neutrals (Warm Mineral)
- **Light Mode:** kanvas `#f6f7f5`, permukaan `#ffffff`, permukaan sekunder `#eff2f0`, garis pemisah `#dce1df`, border kontrol `#c4cdca`, teks `#10191c` / `#435359` / `#5b6d74`.
- **Dark Mode:** kanvas `#0c1214`, permukaan `#131c1f`, permukaan sekunder `#182428`, garis pemisah `#243136`, border kontrol `#33454b`, teks `#f1f5f4` / `#b6c4c8` / `#8fa2a8`.
- `<meta name="theme-color">` mengikuti kanvas (`#f6f7f5` terang, `#0c1214` gelap).

### Semantic Status
Tiap warna status memiliki satu arti konsisten di seluruh portal:
- **Online (Emerald):** banner normal, KPI `Online`, bar riwayat sehat, lencana `Online`.
- **Dilindungi WAF (Sky):** lencana `Dilindungi WAF`.
- **Lambat (Amber):** situs lambat (`> 4000 ms`), garis ambang lambat SVG, segmen bar `bg-amber-500`, SSL `<= 14 hari`.
- **Gangguan (Rose):** banner gangguan, KPI `Perlu Perhatian`, bar/titik gagal, SSL kedaluwarsa (`< 0 hari`).

Baris tabel dan kartu mobile berstatus `offline` atau `degraded` memakai tint latar lembut tanpa border kiri tebal.

## Typography

- **UI & Judul:** `Plus Jakarta Sans` (self-hosted via `laravel-vite-plugin/fonts` `bunny()`, bobot 400, 500, 600, 700).
- **Data Telemetri:** `JetBrains Mono` (bobot 400, 600) dengan `tabular-nums` khusus pada domain, angka KPI, latensi, kode HTTP, masa aktif SSL, penghitung tab/paginasi, skala grafik, dan stempel waktu WITA.
- **Batas Minimum Mobile:** seluruh `<input>` dan `<select>` menggunakan `text-base sm:text-sm` (`16px` di `< 640px`) untuk mencegah auto-zoom iOS Safari.

## Layout & Elevation

- Kontainer terpusat `max-w-7xl` dengan utility `.safe-px`, `.safe-pb`, dan `.safe-bleed` untuk perangkat ber-notch.
- Permukaan datar dengan border hairline `1px` tanpa drop shadow lebar, tanpa glassmorphism, tanpa gradien dekoratif, dan tanpa border aksen kiri `> 1px`.
- Target sentuh `h-11 sm:h-10` (`44px` mobile, `40px` tablet/desktop) pada tombol, tab, input, dan `<select>`.
- Cetak (`@media print`) memaksa latar putih dengan teks gelap dan menyembunyikan kontrol `print:hidden`.

## Constraints

- Portal publik bersifat **read-only** tanpa tombol login, tautan admin, atau tautan placeholder.
- Jangan menampilkan data internal sensitif (`api_key`, `cms_version`, `backup_status`, `total_citizens`).
- Seluruh waktu memakai zona `Asia/Makassar` (WITA) dengan `->locale('id')->translatedFormat(...)`.
- Gunakan komponen `<x-status-badge>` untuk seluruh label status.
- Pertahankan kelas `bg-amber-500` pada segmen riwayat lambat di `show.blade.php` karena `PublicStatusPortalTest` menguji kelas itu.
