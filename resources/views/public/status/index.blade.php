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
                    'name' => 'WebMon Sinjai',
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
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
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

        if (! $summary['last_checked_at'] && ($summary['online'] + $summary['waf_protected']) === 0) {
            $bannerBorderClass = 'border-hairline';
            $bannerDotClass = 'bg-zinc-400 dark:bg-zinc-500';
            $bannerTitle = 'Menunggu pemeriksaan awal';
        } elseif ($issueCount === 0) {
            $bannerBorderClass = 'border-hairline';
            $bannerDotClass = 'bg-emerald-500 dark:bg-emerald-400';
            $bannerTitle = 'Semua website normal';
        } elseif ($summary['offline'] > 0) {
            $bannerBorderClass = 'border-rose-200/80 dark:border-rose-900/60';
            $bannerDotClass = 'bg-rose-500 dark:bg-rose-400';
            $bannerTitle = $summary['degraded'] > 0
                ? "{$summary['offline']} website gangguan, {$summary['degraded']} lambat"
                : "{$summary['offline']} website gangguan";
        } else {
            $bannerBorderClass = 'border-amber-200/80 dark:border-amber-900/60';
            $bannerDotClass = 'bg-amber-500 dark:bg-amber-400';
            $bannerTitle = "{$summary['degraded']} website lambat";
        }
    @endphp

    <x-card aria-label="Status Global" class="{{ $bannerBorderClass }}">
        <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
            <div class="flex items-start gap-3 sm:items-center">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full sm:mt-0 {{ $bannerDotClass }}" aria-hidden="true"></span>
                <div>
                    <p class="text-sm font-medium text-ink-primary">{{ $bannerTitle }}</p>
                    @if ($summary['last_checked_at'])
                        <p class="mt-0.5 text-xs tabular-nums text-ink-muted">
                            Pembaruan {{ \Illuminate\Support\Carbon::parse($summary['last_checked_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                        </p>
                    @endif
                </div>
            </div>
            @if ($issueCount > 0)
                <x-button
                    :href="route('status.index', ['status' => $issueStatusTarget])"
                    variant="secondary"
                    class="w-full shrink-0 text-xs sm:w-auto"
                >
                    {{ $issueButtonLabel }}
                </x-button>
            @endif
        </div>
    </x-card>

    <section aria-label="Ringkasan Status" class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-stat-card label="Total Website" :value="$summary['total']" />

        <x-stat-card
            label="Online"
            :value="$summary['online'] + $summary['waf_protected']"
            :href="route('status.index', ['status' => 'online'])"
            :variant="($summary['online'] + $summary['waf_protected']) > 0 ? 'success' : 'default'"
            :hint="$summary['waf_protected'] > 0 ? $summary['waf_protected'].' dilindungi WAF' : null"
        />

        <x-stat-card
            label="Perlu Perhatian"
            :value="$issueCount"
            :href="$issueCount > 0 ? route('status.index', ['status' => $issueStatusTarget]) : null"
            :variant="$issueCount > 0 ? 'danger' : 'default'"
            :hint="$issueCount > 0 ? $summary['offline'].' gangguan, '.$summary['degraded'].' lambat' : null"
        />

        <x-stat-card
            label="Latensi Server"
            :value="$summary['avg_latency_ms'].' ms'"
            :hint="! $summary['last_checked_at'] ? 'Belum ada pemeriksaan' : null"
        />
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
                class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border px-3.5 text-sm font-medium transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-accent {{ $isActiveTab ? 'border-zinc-900 bg-zinc-900 text-white dark:border-zinc-100 dark:bg-zinc-100 dark:text-zinc-950' : 'border-hairline bg-surface-card text-ink-secondary hover:bg-surface-raised hover:text-ink-primary' }}"
            >
                <span>{{ $label }}</span>
                <span class="text-xs tabular-nums {{ $isActiveTab ? 'text-zinc-300 dark:text-zinc-600' : 'text-ink-muted' }}">
                    {{ $categoryCounts[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </section>

    <x-card class="mt-4">
        <form method="GET" action="{{ route('status.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
            <input type="hidden" name="category" value="{{ $filters['category'] }}">

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="search" class="sr-only">Cari nama instansi atau domain</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $filters['search'] }}"
                    placeholder="Cari instansi atau domain"
                    class="h-10 w-full rounded-lg border border-control-border bg-surface-page px-3 text-sm text-ink-primary placeholder:text-ink-muted focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent"
                >
            </div>

            <div class="relative lg:col-span-2">
                <label for="platform" class="sr-only">Filter platform</label>
                <select
                    id="platform"
                    name="platform"
                    class="h-10 w-full appearance-none rounded-lg border border-control-border bg-surface-page pl-3 pr-9 text-sm text-ink-primary focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent"
                >
                    <option value="">Semua Platform</option>
                    @foreach ($platforms as $platformOption)
                        <option value="{{ $platformOption }}" @selected($filters['platform'] === $platformOption)>
                            {{ $platformOption }}
                        </option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </div>

            <div class="relative lg:col-span-2">
                <label for="status" class="sr-only">Filter status koneksi</label>
                <select
                    id="status"
                    name="status"
                    class="h-10 w-full appearance-none rounded-lg border border-control-border bg-surface-page pl-3 pr-9 text-sm text-ink-primary focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent"
                >
                    <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                    <option value="online" @selected($filters['status'] === 'online')>Online</option>
                    <option value="waf_protected" @selected($filters['status'] === 'waf_protected')>Dilindungi WAF</option>
                    <option value="degraded" @selected($filters['status'] === 'degraded')>Lambat</option>
                    <option value="offline" @selected($filters['status'] === 'offline')>Gangguan</option>
                    <option value="unregistered" @selected($filters['status'] === 'unregistered')>Belum Aktif</option>
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </div>

            <div class="relative lg:col-span-2">
                <label for="sort" class="sr-only">Urutan daftar website</label>
                <select
                    id="sort"
                    name="sort"
                    class="h-10 w-full appearance-none rounded-lg border border-control-border bg-surface-page pl-3 pr-9 text-sm text-ink-primary focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent"
                >
                    <option value="status" @selected($filters['sort'] === 'status')>Urutan Status</option>
                    <option value="latency_asc" @selected($filters['sort'] === 'latency_asc')>Latensi Tercepat</option>
                    <option value="latency_desc" @selected($filters['sort'] === 'latency_desc')>Latensi Terlambat</option>
                    <option value="posts_desc" @selected($filters['sort'] === 'posts_desc')>Artikel Terbanyak</option>
                    <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama A sampai Z</option>
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </div>

            <div class="flex items-center gap-2 lg:col-span-3">
                <x-button type="submit" variant="primary" class="flex-1">
                    Filter
                </x-button>
                <x-button :href="route('status.index')" variant="secondary" class="flex-1">
                    Reset
                </x-button>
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
            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-zinc-200/80 pt-3 dark:border-zinc-800/80">
                @foreach ($activeChips as $chip)
                    <a
                        href="{{ $chip['url'] }}"
                        aria-label="Hapus {{ $chip['label'] }}"
                        class="inline-flex h-10 items-center gap-1.5 rounded-md border border-zinc-200 bg-zinc-50 px-3 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 sm:h-8 dark:border-zinc-800 dark:bg-zinc-800/70 dark:text-zinc-200 dark:hover:bg-zinc-800"
                    >
                        <span>{{ $chip['label'] }}</span>
                        <span aria-hidden="true" class="text-zinc-400">&times;</span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-card :padded="false" class="mt-6 overflow-hidden">
        @if ($websites->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    Tidak ada website yang sesuai filter
                </p>
                <div class="mt-4">
                    <a
                        href="{{ route('status.index') }}"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition-colors duration-150 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600"
                    >
                        Reset
                    </a>
                </div>
            </div>
        @else
            <div class="divide-y divide-zinc-200/80 md:grid md:grid-cols-2 md:gap-px md:divide-y-0 md:bg-zinc-200/80 lg:hidden dark:divide-zinc-800/80 dark:md:bg-zinc-800/80">
                @foreach ($websites as $website)
                    @php
                        $categoryText = $categoryLabels[$website->category] ?? ucfirst($website->category);
                    @endphp
                    <div class="bg-white p-4 dark:bg-zinc-900">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $website->name }}</div>
                                <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $website->domain }}</div>
                            </div>
                            <x-status-badge :status="$website->current_status" class="shrink-0" />
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <dt class="text-zinc-500 dark:text-zinc-400">Kategori</dt>
                                <dd class="mt-0.5 font-medium text-zinc-800 dark:text-zinc-200">{{ $categoryText }}</dd>
                                @if ($website->platform)
                                    <dd class="text-zinc-500 dark:text-zinc-400">{{ $website->platform }}</dd>
                                @endif
                            </div>
                            <div>
                                <dt class="text-zinc-500 dark:text-zinc-400">Latensi</dt>
                                <dd class="mt-0.5 font-medium tabular-nums text-zinc-800 dark:text-zinc-200">
                                    {{ $website->last_response_time_ms !== null ? round($website->last_response_time_ms).' ms' : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-zinc-500 dark:text-zinc-400">SSL</dt>
                                <dd class="mt-0.5 font-medium tabular-nums {{ $website->ssl_days_left !== null && $website->ssl_days_left <= 14 ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-800 dark:text-zinc-200' }}">
                                    {{ $website->ssl_days_left !== null ? $website->ssl_days_left.' hari' : '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-zinc-500 dark:text-zinc-400">Artikel</dt>
                                <dd class="mt-0.5 font-medium tabular-nums text-zinc-800 dark:text-zinc-200">
                                    @if ($website->posts_30d > 0 || $website->total_posts > 0 || $website->latest_post_at !== null)
                                        {{ $website->posts_30d }} artikel
                                    @else
                                        -
                                    @endif
                                </dd>
                                @if ($website->latest_post_at)
                                    <dd class="tabular-nums text-zinc-500 dark:text-zinc-400">
                                        {{ $website->latest_post_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                                    </dd>
                                @endif
                            </div>
                        </dl>

                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <a
                                href="{{ route('status.show', $website->slug) }}"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                            >
                                Lihat Riwayat
                            </a>
                            <a
                                href="{{ $website->url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-zinc-200 bg-zinc-50 px-3 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-800/70 dark:text-zinc-200 dark:hover:bg-zinc-800"
                            >
                                <span>Buka Website</span>
                                <svg class="h-3.5 w-3.5 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 17 17 7M7 7h10v10" />
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-zinc-200/80 text-left text-sm dark:divide-zinc-800/80">
                    <thead class="bg-zinc-50/80 text-xs font-medium text-zinc-500 dark:bg-zinc-900/50 dark:text-zinc-400">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Website</th>
                            <th scope="col" class="px-4 py-3 font-medium">Kategori</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Latensi</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">SSL</th>
                            <th scope="col" class="px-4 py-3 font-medium">Artikel</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/80 dark:divide-zinc-800/80">
                        @foreach ($websites as $website)
                            @php
                                $categoryText = $categoryLabels[$website->category] ?? ucfirst($website->category);
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $website->name }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $website->domain }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-zinc-800 dark:text-zinc-200">{{ $categoryText }}</div>
                                    @if ($website->platform)
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $website->platform }}</div>
                                    @elseif ($website->parent_region)
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $website->parent_region }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <x-status-badge :status="$website->current_status" />
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-zinc-700 dark:text-zinc-300">
                                    @if ($website->last_response_time_ms !== null)
                                        {{ round($website->last_response_time_ms) }} ms
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-600">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums">
                                    @if ($website->ssl_days_left !== null)
                                        <span class="text-sm {{ $website->ssl_days_left <= 14 ? 'font-medium text-amber-600 dark:text-amber-400' : 'text-zinc-700 dark:text-zinc-300' }}">
                                            {{ $website->ssl_days_left }} hari
                                        </span>
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-600">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap tabular-nums">
                                    @if ($website->posts_30d > 0 || $website->total_posts > 0 || $website->latest_post_at !== null)
                                        <div class="text-zinc-800 dark:text-zinc-200">{{ $website->posts_30d }} artikel</div>
                                        @if ($website->latest_post_at)
                                            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                                                {{ $website->latest_post_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-zinc-400 dark:text-zinc-600">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('status.show', $website->slug) }}"
                                            class="inline-flex h-9 items-center justify-center rounded-lg border border-zinc-200 bg-white px-3 text-xs font-medium text-zinc-700 transition-colors duration-150 hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                        >
                                            Riwayat
                                        </a>
                                        <a
                                            href="{{ $website->url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            aria-label="Buka {{ $website->name }}"
                                            class="inline-flex h-9 items-center justify-center gap-1 rounded-lg px-2.5 text-xs font-medium text-zinc-600 transition-colors duration-150 hover:bg-zinc-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100"
                                        >
                                            <span>Buka</span>
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M7 17 17 7M7 7h10v10" />
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($websites->hasPages())
                <div class="border-t border-hairline px-4 py-3">
                    {{ $websites->links('vendor.pagination.tailwind-id') }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
