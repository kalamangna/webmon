<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name', 'Monitoring Website Pemkab Sinjai'))</title>
    <meta name="description" content="Portal pemantauan ketersediaan, latensi, sertifikat SSL, dan keaktifan konten website resmi Pemerintah Kabupaten Sinjai.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('status.index') }}" class="flex flex-col rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-600">
                <span class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ config('app.name', 'Monitoring Website Pemkab Sinjai') }}
                </span>
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    Status Layanan Website OPD, Kecamatan, Kelurahan, dan Desa
                </span>
            </a>

            <div class="flex items-center gap-3">
                <a
                    href="{{ url('/admin') }}"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    Login
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-slate-200 bg-white py-6 dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-2 px-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:px-6 lg:px-8 dark:text-slate-400">
            <span>{{ config('app.name', 'Monitoring Website Pemkab Sinjai') }}</span>
            <span>Pemerintah Kabupaten Sinjai</span>
        </div>
    </footer>
</body>
</html>
