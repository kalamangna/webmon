@extends('layouts.public')

@section('title', 'WebMon Sinjai — Monitoring Website')
@section('canonical', route('status.index'))
@if ($filters['category'] !== 'all' || $filters['status'] !== 'all' || $filters['platform'] !== '' || $filters['sort'] !== 'status' || $filters['search'] !== '' || request()->has('page'))
    @section('meta_robots', 'noindex, follow')
@endif

@push('head')
    @php
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    'name' => config('app.name', 'WebMon Sinjai'),
                    'alternateName' => 'Monitoring Website Pemerintah Kabupaten Sinjai',
                    'url' => route('status.index'),
                    'inLanguage' => 'id-ID',
                ],
                [
                    '@type' => 'GovernmentOrganization',
                    'name' => 'Diskominfo-SP Kabupaten Sinjai',
                    'url' => route('status.index'),
                    'logo' => asset('logo.png'),
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $categoryLabels = [
            'all' => 'Semua',
            'opd' => 'OPD',
            'kecamatan' => 'Kecamatan',
            'kelurahan' => 'Kelurahan',
            'desa' => 'Desa',
        ];

        $issueCount = $summary['offline'] + $summary['degraded'];
        $issueStatusTarget = $summary['offline'] > 0 ? 'offline' : 'degraded';
        $issueButtonLabel = $summary['offline'] > 0 ? 'Lihat Gangguan' : 'Lihat Website Lambat';

        if ($issueCount === 0) {
            $bannerClass = 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200';
            $bannerTitle = 'Semua website aktif berjalan normal';
        } elseif ($summary['offline'] > 0) {
            $bannerClass = 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-200';
            $bannerTitle = $summary['degraded'] > 0
                ? "{$summary['offline']} website mengalami gangguan dan {$summary['degraded']} website lambat"
                : "{$summary['offline']} website mengalami gangguan";
        } else {
            $bannerClass = 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-200';
            $bannerTitle = "{$summary['degraded']} website lambat";
        }
    @endphp

    <section aria-label="Status Global" class="rounded-xl border p-4 {{ $bannerClass }}">
        <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm font-semibold">{{ $bannerTitle }}</p>
                @if ($summary['last_checked_at'])
                    <p class="mt-0.5 text-xs opacity-80">
                        Pembaruan {{ \Illuminate\Support\Carbon::parse($summary['last_checked_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                    </p>
                @endif
            </div>
            @if ($issueCount > 0)
                <a
                    href="{{ route('status.index', ['status' => $issueStatusTarget]) }}"
                    class="inline-flex h-10 w-full shrink-0 items-center justify-center rounded-lg bg-white px-4 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 sm:w-auto dark:bg-slate-900 dark:text-white dark:hover:bg-slate-800"
                >
                    {{ $issueButtonLabel }}
                </a>
            @endif
        </div>
    </section>

    <section aria-label="Ringkasan Status" class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Website Terpantau</p>
            <p class="mt-1.5 text-xl font-bold text-slate-900 sm:mt-2 sm:text-2xl dark:text-white">{{ $summary['total'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">OPD, kecamatan, kelurahan, dan desa</p>
        </div>

        <a
            href="{{ route('status.index', ['status' => 'online']) }}"
            class="block rounded-xl border border-slate-200 bg-white p-3.5 transition hover:border-emerald-300 focus:outline-none focus:ring-2 focus:ring-blue-600 sm:p-4 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-800"
        >
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status Online</p>
            <p class="mt-1.5 text-xl font-bold text-emerald-600 sm:mt-2 sm:text-2xl dark:text-emerald-400">{{ $summary['online'] + $summary['waf_protected'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                @if ($summary['waf_protected'] > 0)
                    Termasuk {{ $summary['waf_protected'] }} dilindungi WAF
                @else
                    Dapat diakses normal
                @endif
            </p>
        </a>

        @if ($issueCount > 0)
            <a
                href="{{ route('status.index', ['status' => $issueStatusTarget]) }}"
                class="block rounded-xl border border-slate-200 bg-white p-3.5 transition hover:border-rose-300 focus:outline-none focus:ring-2 focus:ring-blue-600 sm:p-4 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-rose-800"
            >
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Perhatian</p>
                <p class="mt-1.5 text-xl font-bold text-rose-600 sm:mt-2 sm:text-2xl dark:text-rose-400">{{ $issueCount }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ $summary['offline'] }} gangguan, {{ $summary['degraded'] }} lambat, {{ $summary['unregistered'] }} belum aktif
                </p>
            </a>
        @else
            <div class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Perhatian</p>
                <p class="mt-1.5 text-xl font-bold text-rose-600 sm:mt-2 sm:text-2xl dark:text-rose-400">{{ $issueCount }}</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    {{ $summary['offline'] }} gangguan, {{ $summary['degraded'] }} lambat, {{ $summary['unregistered'] }} belum aktif
                </p>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Rata-rata Latensi</p>
            <p class="mt-1.5 text-xl font-bold text-slate-900 sm:mt-2 sm:text-2xl dark:text-white">{{ $summary['avg_latency_ms'] }} ms</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                @if ($summary['last_checked_at'])
                    Respons server aktif
                @else
                    Belum ada pemeriksaan
                @endif
            </p>
        </div>
    </section>

    <section class="mt-6 flex gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0" aria-label="Filter Kategori Instansi">
        @foreach ($categoryLabels as $key => $label)
            @php
                $isActiveTab = $filters['category'] === $key;
                $tabParams = array_filter([
                    'category' => $key === 'all' ? null : $key,
                    'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                    'platform' => $filters['platform'] !== '' ? $filters['platform'] : null,
                    'sort' => $filters['sort'] !== 'status' ? $filters['sort'] : null,
                    'search' => $filters['search'] !== '' ? $filters['search'] : null,
                ]);
            @endphp
            <a
                href="{{ route('status.index', $tabParams) }}"
                class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-blue-600 {{ $isActiveTab ? 'border-blue-600 bg-blue-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800' }}"
            >
                <span>{{ $label }}</span>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $isActiveTab ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                    {{ $categoryCounts[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </section>

    <section class="mt-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <form method="GET" action="{{ route('status.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
            <input type="hidden" name="category" value="{{ $filters['category'] }}">

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="search" class="sr-only">Cari nama instansi atau domain</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $filters['search'] }}"
                    placeholder="tompobulu.desa.id, Inspektorat Daerah"
                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                >
            </div>

            <div class="relative lg:col-span-2">
                <label for="platform" class="sr-only">Filter platform</label>
                <select
                    id="platform"
                    name="platform"
                    class="h-10 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3 pr-9 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                >
                    <option value="">Semua Platform</option>
                    @foreach ($platforms as $platformOption)
                        <option value="{{ $platformOption }}" @selected($filters['platform'] === $platformOption)>
                            {{ $platformOption }}
                        </option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="relative lg:col-span-2">
                <label for="status" class="sr-only">Filter status koneksi</label>
                <select
                    id="status"
                    name="status"
                    class="h-10 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3 pr-9 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                >
                    <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                    <option value="online" @selected($filters['status'] === 'online')>Online</option>
                    <option value="waf_protected" @selected($filters['status'] === 'waf_protected')>Dilindungi WAF</option>
                    <option value="degraded" @selected($filters['status'] === 'degraded')>Lambat</option>
                    <option value="offline" @selected($filters['status'] === 'offline')>Gangguan</option>
                    <option value="unregistered" @selected($filters['status'] === 'unregistered')>Belum Aktif</option>
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="relative lg:col-span-2">
                <label for="sort" class="sr-only">Urutan daftar website</label>
                <select
                    id="sort"
                    name="sort"
                    class="h-10 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3 pr-9 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                >
                    <option value="status" @selected($filters['sort'] === 'status')>Urutan Status</option>
                    <option value="latency_asc" @selected($filters['sort'] === 'latency_asc')>Latensi Tercepat</option>
                    <option value="latency_desc" @selected($filters['sort'] === 'latency_desc')>Latensi Terlambat</option>
                    <option value="posts_desc" @selected($filters['sort'] === 'posts_desc')>Artikel Terbanyak</option>
                    <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama A sampai Z</option>
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="flex items-center gap-2 lg:col-span-3">
                <button
                    type="submit"
                    class="inline-flex h-10 flex-1 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600"
                >
                    Filter
                </button>
                <a
                    href="{{ route('status.index') }}"
                    class="inline-flex h-10 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    Reset
                </a>
            </div>
        </form>

        @php
            $statusFilterLabels = [
                'online' => 'Online',
                'waf_protected' => 'Dilindungi WAF',
                'degraded' => 'Lambat',
                'offline' => 'Gangguan',
                'unregistered' => 'Belum Aktif',
            ];

            $sortFilterLabels = [
                'latency_asc' => 'Latensi Tercepat',
                'latency_desc' => 'Latensi Terlambat',
                'posts_desc' => 'Artikel Terbanyak',
                'name_asc' => 'Nama A sampai Z',
            ];

            $currentFilterParams = array_filter([
                'category' => $filters['category'] !== 'all' ? $filters['category'] : null,
                'platform' => $filters['platform'] !== '' ? $filters['platform'] : null,
                'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                'sort' => $filters['sort'] !== 'status' ? $filters['sort'] : null,
                'search' => $filters['search'] !== '' ? $filters['search'] : null,
            ]);

            $activeChips = [];

            if ($filters['category'] !== 'all') {
                $params = $currentFilterParams;
                unset($params['category']);
                $activeChips[] = [
                    'label' => 'Kategori: '.($categoryLabels[$filters['category']] ?? ucfirst($filters['category'])),
                    'url' => route('status.index', $params),
                ];
            }

            if ($filters['platform'] !== '') {
                $params = $currentFilterParams;
                unset($params['platform']);
                $activeChips[] = [
                    'label' => 'Platform: '.$filters['platform'],
                    'url' => route('status.index', $params),
                ];
            }

            if ($filters['status'] !== 'all') {
                $params = $currentFilterParams;
                unset($params['status']);
                $activeChips[] = [
                    'label' => 'Status: '.($statusFilterLabels[$filters['status']] ?? $filters['status']),
                    'url' => route('status.index', $params),
                ];
            }

            if ($filters['sort'] !== 'status') {
                $params = $currentFilterParams;
                unset($params['sort']);
                $activeChips[] = [
                    'label' => 'Urutan: '.($sortFilterLabels[$filters['sort']] ?? $filters['sort']),
                    'url' => route('status.index', $params),
                ];
            }

            if ($filters['search'] !== '') {
                $params = $currentFilterParams;
                unset($params['search']);
                $activeChips[] = [
                    'label' => 'Pencarian: '.$filters['search'],
                    'url' => route('status.index', $params),
                ];
            }
        @endphp

        @if ($activeChips !== [])
            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                @foreach ($activeChips as $chip)
                    <a
                        href="{{ $chip['url'] }}"
                        aria-label="Hapus {{ $chip['label'] }}"
                        class="inline-flex h-10 items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 sm:h-8 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <span>{{ $chip['label'] }}</span>
                        <span aria-hidden="true" class="text-slate-400 dark:text-slate-400">&times;</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        @if ($websites->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">
                    Tidak ada website yang sesuai filter
                </p>
                <div class="mt-4">
                    <a
                        href="{{ route('status.index') }}"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600"
                    >
                        Reset
                    </a>
                </div>
            </div>
        @else
            <div class="divide-y divide-slate-200 md:grid md:grid-cols-2 md:gap-px md:divide-y-0 md:bg-slate-200 lg:hidden dark:divide-slate-800 dark:md:bg-slate-800">
                @foreach ($websites as $website)
                    @php
                        $categoryText = $categoryLabels[$website->category] ?? ucfirst($website->category);
                    @endphp
                    <div class="bg-white p-4 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $website->name }}</div>
                                <div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $website->domain }}</div>
                            </div>
                            <x-status-badge :status="$website->current_status" class="shrink-0" />
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <dt class="text-slate-500 dark:text-slate-400">Kategori</dt>
                                <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">{{ $categoryText }}</dd>
                                @if ($website->platform)
                                    <dd class="text-slate-500 dark:text-slate-400">{{ $website->platform }}</dd>
                                @endif
                            </div>
                            <div>
                                <dt class="text-slate-500 dark:text-slate-400">Latensi</dt>
                                <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">
                                    {{ $website->last_response_time_ms !== null ? round($website->last_response_time_ms).' ms' : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500 dark:text-slate-400">SSL</dt>
                                <dd class="mt-0.5 font-medium {{ $website->ssl_days_left !== null && $website->ssl_days_left <= 14 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-slate-200' }}">
                                    {{ $website->ssl_days_left !== null ? $website->ssl_days_left.' hari' : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500 dark:text-slate-400">Artikel 30 Hari</dt>
                                <dd class="mt-0.5 font-medium text-slate-800 dark:text-slate-200">
                                    @if ($website->posts_30d > 0 || $website->total_posts > 0 || $website->latest_post_at !== null)
                                        {{ $website->posts_30d }} artikel
                                    @else
                                        -
                                    @endif
                                </dd>
                                @if ($website->latest_post_at)
                                    <dd class="text-slate-500 dark:text-slate-400">
                                        Terakhir {{ $website->latest_post_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                                    </dd>
                                @endif
                            </div>
                        </dl>

                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <a
                                href="{{ route('status.show', $website->slug) }}"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            >
                                Lihat Riwayat
                            </a>
                            <a
                                href="{{ $website->url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-3 text-xs font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600"
                            >
                                Buka Website
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th scope="col" class="px-4 py-3">Instansi dan Domain</th>
                            <th scope="col" class="px-4 py-3">Kategori</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Latensi</th>
                            <th scope="col" class="px-4 py-3">Sertifikat SSL</th>
                            <th scope="col" class="px-4 py-3">Artikel 30 Hari</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($websites as $website)
                            @php
                                $categoryText = $categoryLabels[$website->category] ?? ucfirst($website->category);
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $website->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $website->domain }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $categoryText }}</div>
                                    @if ($website->platform)
                                        <div class="text-xs text-slate-600 dark:text-slate-300">{{ $website->platform }}</div>
                                    @elseif ($website->parent_region)
                                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $website->parent_region }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <x-status-badge :status="$website->current_status" />
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-700 dark:text-slate-300">
                                    @if ($website->last_response_time_ms !== null)
                                        {{ round($website->last_response_time_ms) }} ms
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($website->ssl_days_left !== null)
                                        <span class="text-sm {{ $website->ssl_days_left <= 14 ? 'font-semibold text-amber-600 dark:text-amber-400' : 'text-slate-700 dark:text-slate-300' }}">
                                            {{ $website->ssl_days_left }} hari
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($website->posts_30d > 0 || $website->total_posts > 0 || $website->latest_post_at !== null)
                                        <div class="text-slate-800 dark:text-slate-200">{{ $website->posts_30d }} artikel</div>
                                        @if ($website->latest_post_at)
                                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                                Terakhir {{ $website->latest_post_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('status.show', $website->slug) }}"
                                            class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                        >
                                            Lihat Riwayat
                                        </a>
                                        <a
                                            href="{{ $website->url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-3 text-xs font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600"
                                        >
                                            Buka Website
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($websites->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $websites->links('vendor.pagination.tailwind-id') }}
                </div>
            @endif
        @endif
    </section>
@endsection
