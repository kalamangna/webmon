<!DOCTYPE html>
<html lang="id" class="motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        $decodeSection = static fn (string $name): string => html_entity_decode(
            trim($__env->yieldContent($name)),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );
        $metaTitle = $decodeSection('title') ?: config('app.name', 'WebMon Sinjai').' - Monitoring Website';
        $metaDescription = $decodeSection('meta_description') ?: 'Pantau status, latensi, SSL, dan aktivitas website OPD, Kecamatan, Kelurahan, serta Desa di Kabupaten Sinjai.';
        $canonicalUrl = $decodeSection('canonical') ?: url()->current();
        $metaRobots = $decodeSection('meta_robots') ?: 'index, follow';
    @endphp
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <meta name="author" content="Diskominfo-SP Kabupaten Sinjai">
    <meta id="theme-color-meta" name="theme-color" content="#f8fafc">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('logo.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ config('app.name', 'WebMon Sinjai') }}">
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
            const isDark = saved === 'dark' || (!saved && prefersDark);
            if (isDark) {
                document.documentElement.classList.add('dark');
            }
            document.getElementById('theme-color-meta')?.setAttribute('content', isDark ? '#020617' : '#f8fafc');
        })();
    </script>
    @vite('resources/css/app.css')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-blue-600 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-blue-300 print:hidden"
    >
        Lewati ke konten utama
    </a>
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="safe-px mx-auto flex max-w-7xl items-center justify-between gap-3 py-3.5 sm:py-4">
            <a href="{{ route('status.index') }}" class="flex min-w-0 flex-1 items-center gap-3 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-600">
                <picture class="shrink-0">
                    <source srcset="{{ asset('logo-sm.webp') }}" type="image/webp">
                    <img
                        src="{{ asset('logo.png') }}"
                        alt="Logo Pemerintah Kabupaten Sinjai"
                        width="40"
                        height="40"
                        decoding="async"
                        class="h-9 w-9 object-contain sm:h-10 sm:w-10"
                    >
                </picture>
                <span class="flex min-w-0 flex-col">
                    <span class="truncate text-base font-bold leading-tight tracking-tight text-slate-900 sm:text-lg dark:text-white">
                        {{ config('app.name', 'WebMon Sinjai') }}
                    </span>
                    <span class="truncate text-xs text-slate-500 dark:text-slate-400">
                        Monitoring Website
                    </span>
                </span>
            </a>

            <button
                id="theme-toggle"
                type="button"
                aria-label="Mode gelap"
                class="relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 transition-[color,background-color,border-color,transform] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-slate-100 active:scale-[0.96] focus:outline-none focus:ring-2 focus:ring-blue-600 print:hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                <svg
                    id="theme-icon-sun"
                    class="pointer-events-none absolute h-5 w-5 scale-50 -rotate-90 opacity-0 transition-[transform,opacity] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] dark:scale-100 dark:rotate-0 dark:opacity-100"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.75"
                    aria-hidden="true"
                >
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
                </svg>
                <svg
                    id="theme-icon-moon"
                    class="pointer-events-none absolute h-5 w-5 scale-100 rotate-0 opacity-100 transition-[transform,opacity] duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] dark:scale-50 dark:rotate-90 dark:opacity-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.75"
                    aria-hidden="true"
                >
                    <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79Z" />
                </svg>
            </button>
        </div>
    </header>

    <main id="main-content" tabindex="-1" class="safe-px mx-auto w-full max-w-7xl flex-1 py-6 focus:outline-none sm:py-8">
        @yield('content')
    </main>

    <footer class="safe-pb mt-12 border-t border-slate-200 bg-white pt-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="safe-px mx-auto flex max-w-7xl flex-col items-start justify-between gap-1 text-xs text-slate-500 sm:flex-row sm:items-center sm:gap-2 dark:text-slate-400">
            <span>{{ config('app.name', 'WebMon Sinjai') }} • v{{ config('app.version') }}</span>
            <a
                href="https://sinjaikab.go.id"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Diskominfo-SP Kabupaten Sinjai (buka di tab baru)"
                class="inline-flex min-h-10 items-center transition hover:text-slate-700 hover:underline focus:outline-none focus:ring-2 focus:ring-blue-600 sm:min-h-0 dark:hover:text-slate-200"
            >
                Diskominfo-SP Kabupaten Sinjai
            </a>
        </div>
    </footer>

    <script>
        (() => {
            const toggle = document.getElementById('theme-toggle');
            if (! toggle) return;

            const root = document.documentElement;
            const themeColorMeta = document.getElementById('theme-color-meta');
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            let fallbackTimer;

            const applyTheme = (isDark) => {
                root.classList.toggle('dark', isDark);
                localStorage.setItem('webmon_theme', isDark ? 'dark' : 'light');
                toggle.setAttribute('aria-pressed', String(isDark));
                themeColorMeta?.setAttribute('content', isDark ? '#020617' : '#f8fafc');
            };

            toggle.setAttribute('aria-pressed', String(root.classList.contains('dark')));

            toggle.addEventListener('click', () => {
                const nextIsDark = ! root.classList.contains('dark');

                if (reducedMotion.matches) {
                    applyTheme(nextIsDark);
                    return;
                }

                if (typeof document.startViewTransition === 'function') {
                    document.startViewTransition(() => applyTheme(nextIsDark));
                    return;
                }

                root.classList.add('theme-transitioning');
                clearTimeout(fallbackTimer);
                applyTheme(nextIsDark);
                fallbackTimer = setTimeout(() => {
                    root.classList.remove('theme-transitioning');
                }, 260);
            });
        })();
    </script>
</body>
</html>
