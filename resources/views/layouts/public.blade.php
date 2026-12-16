<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $metaTitle = trim($__env->yieldContent('title')) ?: 'WebMon Sinjai — Monitoring Website';
        $metaDescription = trim($__env->yieldContent('meta_description')) ?: 'Portal Diskominfo-SP Kabupaten Sinjai untuk memantau status, latensi, SSL, dan keaktifan website OPD, Kecamatan, Kelurahan, dan Desa.';
        $canonicalUrl = trim($__env->yieldContent('canonical')) ?: url()->current();
        $metaRobots = trim($__env->yieldContent('meta_robots')) ?: 'index, follow';
    @endphp
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <meta name="author" content="Diskominfo-SP Kabupaten Sinjai">
    <meta name="theme-color" content="#fafafa" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#09090b" media="(prefers-color-scheme: dark)">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('logo.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="WebMon Sinjai">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ asset('meta.png') }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1640">
    <meta property="og:image:height" content="924">
    <meta property="og:image:alt" content="{{ $metaTitle }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ asset('meta.png') }}">
    <meta name="twitter:image:alt" content="{{ $metaTitle }}">
    @stack('head')
    <script>
        (() => {
            const saved = localStorage.getItem('webmon_theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-surface-page text-ink-primary antialiased">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-accent focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:outline-none focus:ring-2 focus:ring-accent"
    >
        Lewati ke konten utama
    </a>
    <header class="border-b border-hairline bg-surface-card">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('status.index') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent">
                <img
                    src="{{ asset('logo.png') }}"
                    alt="Logo Pemerintah Kabupaten Sinjai"
                    class="h-9 w-auto shrink-0 object-contain sm:h-10"
                >
                <span class="flex min-w-0 flex-col">
                    <span class="truncate text-base font-semibold leading-tight text-ink-primary sm:text-lg">
                        WebMon Sinjai
                    </span>
                    <span class="truncate text-xs text-ink-muted">
                        Monitoring Website
                    </span>
                </span>
            </a>

            <button
                id="theme-toggle"
                type="button"
                aria-label="Ubah tema tampilan"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-control-border bg-surface-card text-ink-secondary transition-colors duration-150 hover:bg-surface-raised hover:text-ink-primary focus:outline-none focus:ring-2 focus:ring-accent"
            >
                <svg id="theme-icon-sun" class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
                </svg>
                <svg id="theme-icon-moon" class="block h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z" />
                </svg>
            </button>
        </div>
    </header>

    <main id="main-content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-hairline bg-surface-card py-6">
        <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-2 px-4 text-xs text-ink-muted sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <span class="tabular-nums">WebMon Sinjai • v{{ config('app.version') }}</span>
            <a
                href="https://sinjaikab.go.id"
                target="_blank"
                rel="noopener noreferrer"
                class="transition-colors duration-150 hover:text-ink-primary hover:underline focus:outline-none focus:ring-2 focus:ring-accent"
            >
                Diskominfo-SP Kabupaten Sinjai
            </a>
        </div>
    </footer>

    <script>
        (() => {
            const toggle = document.getElementById('theme-toggle');
            if (! toggle) return;

            toggle.setAttribute('aria-pressed', String(document.documentElement.classList.contains('dark')));

            toggle.addEventListener('click', () => {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('webmon_theme', isDark ? 'dark' : 'light');
                toggle.setAttribute('aria-pressed', String(isDark));
            });
        })();
    </script>
</body>
</html>
