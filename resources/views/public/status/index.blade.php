@extends('layouts.public')

@section('title', config('app.name', 'WebMon Sinjai').' - Monitoring Website')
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
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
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
            $bannerClass = 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/80 dark:bg-emerald-950/60 dark:text-emerald-200';
            $bannerDotClass = 'bg-emerald-600 dark:bg-emerald-400';
            $bannerTitle = 'Semua website normal';
        } elseif ($summary['offline'] > 0) {
            $bannerClass = 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-900/80 dark:bg-rose-950/60 dark:text-rose-200';
            $bannerDotClass = 'bg-rose-600 dark:bg-rose-400';
            $bannerTitle = $summary['degraded'] > 0
                ? "{$summary['offline']} website gangguan, {$summary['degraded']} lambat"
                : "{$summary['offline']} website gangguan";
        } else {
            $bannerClass = 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900/80 dark:bg-amber-950/60 dark:text-amber-200';
            $bannerDotClass = 'bg-amber-600 dark:bg-amber-400';
            $bannerTitle = "{$summary['degraded']} website lambat";
        }
    @endphp

    <h1 class="sr-only">Status Website Pemerintah Kabupaten Sinjai</h1>

    <section aria-label="Status Global" class="rounded-xl border p-4 {{ $bannerClass }}">
        <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
            <div class="flex items-start gap-2.5">
                <span aria-hidden="true" class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $bannerDotClass }}"></span>
                <div>
                    <h2 class="text-sm font-semibold">{{ $bannerTitle }}</h2>
                    @if ($summary['last_checked_at'])
                        <p class="mt-0.5 font-mono text-xs tabular-nums opacity-85">
                            Diperbarui {{ \Illuminate\Support\Carbon::parse($summary['last_checked_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                        </p>
                    @endif
                </div>
            </div>
            @if ($issueCount > 0)
                <a
                    href="{{ route('status.index', ['status' => $issueStatusTarget]) }}"
                    class="inline-flex h-11 w-full shrink-0 items-center justify-center rounded-lg border border-control bg-surface px-4 text-xs font-semibold text-ink transition hover:bg-surface-subtle focus:outline-none focus:ring-2 focus:ring-brand-ink print:hidden sm:h-10 sm:w-auto"
                >
                    {{ $issueButtonLabel }}
                </a>
            @endif
        </div>
    </section>

    <section aria-label="Ringkasan Status" class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4 sm:gap-4">
        <div class="rounded-xl border border-hairline bg-surface p-3.5 sm:p-4">
            <p class="text-xs font-medium text-ink-muted">Total Website</p>
            <p class="mt-1.5 font-mono text-xl font-semibold tabular-nums text-ink sm:mt-2 sm:text-2xl">{{ $summary['total'] }}</p>
        </div>

        <a
            href="{{ route('status.index', ['status' => 'online']) }}"
            class="block rounded-xl border border-hairline bg-surface p-3.5 transition hover:border-emerald-300 focus:outline-none focus:ring-2 focus:ring-brand-ink sm:p-4 dark:hover:border-emerald-800"
        >
            <p class="text-xs font-medium text-ink-muted">Online</p>
            <p class="mt-1.5 font-mono text-xl font-semibold tabular-nums text-emerald-700 sm:mt-2 sm:text-2xl dark:text-emerald-400">{{ $summary['online'] + $summary['waf_protected'] }}</p>
            @if ($summary['waf_protected'] > 0)
                <p class="mt-1 text-xs text-ink-muted">{{ $summary['waf_protected'] }} dilindungi WAF</p>
            @endif
        </a>

        @if ($issueCount > 0)
            <a
                href="{{ route('status.index', ['status' => $issueStatusTarget]) }}"
                class="block rounded-xl border border-hairline bg-surface p-3.5 transition hover:border-rose-300 focus:outline-none focus:ring-2 focus:ring-brand-ink sm:p-4 dark:hover:border-rose-800"
            >
                <p class="text-xs font-medium text-ink-muted">Perlu Perhatian</p>
                <p class="mt-1.5 font-mono text-xl font-semibold tabular-nums text-rose-700 sm:mt-2 sm:text-2xl dark:text-rose-400">{{ $issueCount }}</p>
                <p class="mt-1 text-xs text-ink-muted">
                    {{ $summary['offline'] }} gangguan, {{ $summary['degraded'] }} lambat
                </p>
            </a>
        @else
            <div class="rounded-xl border border-hairline bg-surface p-3.5 sm:p-4">
                <p class="text-xs font-medium text-ink-muted">Perlu Perhatian</p>
                <p class="mt-1.5 font-mono text-xl font-semibold tabular-nums text-ink sm:mt-2 sm:text-2xl">{{ $issueCount }}</p>
            </div>
        @endif

        <div class="rounded-xl border border-hairline bg-surface p-3.5 sm:p-4">
            <p class="text-xs font-medium text-ink-muted">Rata-rata Latensi</p>
            <p class="mt-1.5 font-mono text-xl font-semibold tabular-nums text-ink sm:mt-2 sm:text-2xl">{{ $summary['avg_latency_ms'] }} ms</p>
            @if (! $summary['last_checked_at'])
                <p class="mt-1 text-xs text-ink-muted">Belum ada pemeriksaan</p>
            @endif
        </div>
    </section>

    <section class="safe-bleed mt-5 flex snap-x snap-mandatory gap-2 overflow-x-auto py-1 print:hidden sm:mt-6 sm:flex-wrap sm:overflow-visible sm:p-0" aria-label="Filter Kategori Instansi">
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
                @if ($isActiveTab) aria-current="page" @endif
                class="inline-flex h-11 shrink-0 snap-start items-center gap-2 rounded-lg border px-4 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10 {{ $isActiveTab ? 'border-brand bg-brand text-white' : 'border-hairline bg-surface text-ink-secondary hover:bg-surface-subtle hover:text-ink' }}"
            >
                <span>{{ $label }}</span>
                <span class="rounded-full px-2 py-0.5 font-mono text-xs tabular-nums {{ $isActiveTab ? 'bg-brand-hover text-white' : 'bg-surface-subtle text-ink-muted' }}">
                    {{ $categoryCounts[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </section>

    <section class="mt-3 rounded-xl border border-hairline bg-surface p-4 print:hidden sm:mt-4">
        <form method="GET" action="{{ route('status.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
            <input type="hidden" name="category" value="{{ $filters['category'] }}">

            <div class="min-w-0 sm:col-span-2 lg:col-span-3">
                <label for="search" class="sr-only">Cari nama instansi atau domain</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    maxlength="100"
                    value="{{ $filters['search'] }}"
                    placeholder="Cari instansi atau domain..."
                    class="h-11 w-full rounded-lg border border-control bg-surface px-3 text-base text-ink placeholder:text-ink-muted focus:border-brand-ink focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10 sm:text-sm"
                >
            </div>

            <div class="relative min-w-0 lg:col-span-2">
                <label for="platform" class="sr-only">Filter platform</label>
                <select
                    id="platform"
                    name="platform"
                    class="h-11 w-full appearance-none rounded-lg border border-control bg-surface pl-3 pr-9 text-base text-ink focus:border-brand-ink focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10 sm:text-sm"
                >
                    <option value="">Semua Platform</option>
                    @foreach ($platforms as $platformOption)
                        <option value="{{ $platformOption }}" @selected($filters['platform'] === $platformOption)>
                            {{ $platformOption }}
                        </option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="relative min-w-0 lg:col-span-2">
                <label for="status" class="sr-only">Filter status koneksi</label>
                <select
                    id="status"
                    name="status"
                    class="h-11 w-full appearance-none rounded-lg border border-control bg-surface pl-3 pr-9 text-base text-ink focus:border-brand-ink focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10 sm:text-sm"
                >
                    <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                    <option value="online" @selected($filters['status'] === 'online')>Online</option>
                    <option value="waf_protected" @selected($filters['status'] === 'waf_protected')>Dilindungi WAF</option>
                    <option value="degraded" @selected($filters['status'] === 'degraded')>Lambat</option>
                    <option value="offline" @selected($filters['status'] === 'offline')>Gangguan</option>
                    <option value="unregistered" @selected($filters['status'] === 'unregistered')>Belum Aktif</option>
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="relative min-w-0 lg:col-span-2">
                <label for="sort" class="sr-only">Urutan daftar website</label>
                <select
                    id="sort"
                    name="sort"
                    class="h-11 w-full appearance-none rounded-lg border border-control bg-surface pl-3 pr-9 text-base text-ink focus:border-brand-ink focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10 sm:text-sm"
                >
                    <option value="status" @selected($filters['sort'] === 'status')>Prioritas Status</option>
                    <option value="latency_asc" @selected($filters['sort'] === 'latency_asc')>Latensi Terendah</option>
                    <option value="latency_desc" @selected($filters['sort'] === 'latency_desc')>Latensi Tertinggi</option>
                    <option value="posts_desc" @selected($filters['sort'] === 'posts_desc')>Artikel Terbanyak</option>
                    <option value="name_asc" @selected($filters['sort'] === 'name_asc')>Nama A sampai Z</option>
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="flex items-center gap-2 lg:col-span-3">
                <button
                    type="submit"
                    class="inline-flex h-11 flex-1 items-center justify-center whitespace-nowrap rounded-lg bg-brand px-3 text-sm font-medium text-white transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10"
                >
                    Terapkan
                </button>
                <a
                    href="{{ route('status.index') }}"
                    class="inline-flex h-11 flex-1 items-center justify-center whitespace-nowrap rounded-lg border border-control bg-surface px-3 text-sm font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10"
                >
                    Hapus Filter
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
                'latency_asc' => 'Latensi Terendah',
                'latency_desc' => 'Latensi Tertinggi',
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
            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-hairline pt-3">
                @foreach ($activeChips as $chip)
                    <a
                        href="{{ $chip['url'] }}"
                        aria-label="Hapus {{ $chip['label'] }}"
                        class="inline-flex min-h-10 max-w-full items-center gap-1.5 rounded-full border border-hairline bg-surface-subtle px-3 py-1.5 text-xs font-medium text-ink-secondary transition hover:border-control hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-9 sm:min-h-0 sm:py-0"
                    >
                        <span class="min-w-0 break-words">{{ $chip['label'] }}</span>
                        <span aria-hidden="true" class="shrink-0 text-ink-muted">&times;</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-6 overflow-hidden rounded-xl border border-hairline bg-surface">
        @if ($websites->isEmpty())
            <div class="px-4 py-10 text-center sm:px-6 sm:py-12">
                <p class="text-sm font-medium text-ink-secondary">
                    Tidak ada website yang cocok.
                </p>
                <div class="mt-4">
                    <a
                        href="{{ route('status.index') }}"
                        class="inline-flex h-11 items-center justify-center rounded-lg bg-brand px-6 text-sm font-medium text-white transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10"
                    >
                        Hapus Filter
                    </a>
                </div>
            </div>
        @else
            <div class="divide-y divide-hairline md:grid md:grid-cols-2 md:gap-px md:divide-y-0 md:bg-hairline lg:hidden">
                @foreach ($websites as $website)
                    @php
                        $categoryText = $categoryLabels[$website->category] ?? ucfirst($website->category);
                        $issueCardBg = match ($website->current_status) {
                            'offline' => 'bg-rose-50/40 dark:bg-rose-950/25',
                            'degraded' => 'bg-amber-50/40 dark:bg-amber-950/20',
                            default => 'bg-surface',
                        };
                    @endphp
                    <div class="p-4 last:odd:md:col-span-2 {{ $issueCardBg }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="break-words font-semibold text-ink">{{ $website->name }}</div>
                                <div class="truncate font-mono text-xs text-ink-muted">{{ $website->domain }}</div>
                            </div>
                            <x-status-badge :status="$website->current_status" class="shrink-0" />
                        </div>

                        <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                            <div class="min-w-0">
                                <dt class="text-ink-muted">Kategori</dt>
                                <dd class="mt-0.5 break-words font-medium text-ink-secondary">{{ $categoryText }}</dd>
                                @if ($website->platform)
                                    <dd class="break-words text-ink-muted">{{ $website->platform }}</dd>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <dt class="text-ink-muted">Latensi</dt>
                                <dd class="mt-0.5 font-mono tabular-nums {{ $website->current_status === 'degraded' ? 'font-semibold text-amber-700 dark:text-amber-400' : 'text-ink-secondary' }}">
                                    {{ $website->last_response_time_ms !== null ? round($website->last_response_time_ms).' ms' : '-' }}
                                </dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-ink-muted">SSL</dt>
                                <dd class="mt-0.5 font-mono tabular-nums {{ $website->ssl_days_left !== null && $website->ssl_days_left < 0 ? 'font-semibold text-rose-700 dark:text-rose-400' : ($website->ssl_days_left !== null && $website->ssl_days_left <= 14 ? 'font-semibold text-amber-700 dark:text-amber-400' : 'text-ink-secondary') }}">
                                    @if ($website->ssl_days_left === null)
                                        -
                                    @elseif ($website->ssl_days_left < 0)
                                        Kedaluwarsa
                                    @else
                                        {{ $website->ssl_days_left }} hari
                                    @endif
                                </dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-ink-muted">Artikel<span class="sr-only"> (30 hari terakhir)</span></dt>
                                <dd class="mt-0.5 font-medium tabular-nums text-ink-secondary">
                                    @if ($website->posts_30d > 0 || $website->total_posts > 0 || $website->latest_post_at !== null)
                                        {{ $website->posts_30d }} artikel
                                    @else
                                        -
                                    @endif
                                </dd>
                                @if ($website->latest_post_at)
                                    <dd class="font-mono text-ink-muted">
                                        {{ $website->latest_post_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                                    </dd>
                                @endif
                            </div>
                        </dl>

                        <div class="mt-3 grid grid-cols-2 gap-2 print:hidden">
                            <a
                                href="{{ route('status.show', $website->slug) }}"
                                aria-label="Lihat riwayat {{ $website->name }}"
                                class="inline-flex h-11 items-center justify-center rounded-lg border border-control bg-surface px-3 text-xs font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10"
                            >
                                Lihat Riwayat
                            </a>
                            <a
                                href="{{ $website->url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Buka website {{ $website->name }} di tab baru"
                                class="inline-flex h-11 items-center justify-center rounded-lg bg-brand px-3 text-xs font-medium text-white transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand-ink sm:h-10"
                            >
                                Buka Website
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-hairline text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-semibold uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th scope="col" class="px-3 py-3 xl:px-4">Website</th>
                            <th scope="col" class="px-3 py-3 xl:px-4">Kategori</th>
                            <th scope="col" class="px-3 py-3 xl:px-4">Status</th>
                            <th scope="col" class="px-3 py-3 xl:px-4">Latensi</th>
                            <th scope="col" class="px-3 py-3 xl:px-4">SSL</th>
                            <th scope="col" class="px-3 py-3 xl:px-4">Artikel<span class="sr-only"> (30 hari terakhir)</span></th>
                            <th scope="col" class="px-3 py-3 text-right print:hidden xl:px-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($websites as $website)
                            @php
                                $categoryText = $categoryLabels[$website->category] ?? ucfirst($website->category);
                                $issueRowBg = match ($website->current_status) {
                                    'offline' => 'bg-rose-50/35 hover:bg-rose-50/70 dark:bg-rose-950/20 dark:hover:bg-rose-950/35',
                                    'degraded' => 'bg-amber-50/35 hover:bg-amber-50/70 dark:bg-amber-950/15 dark:hover:bg-amber-950/30',
                                    default => 'hover:bg-surface-subtle',
                                };
                            @endphp
                            <tr class="transition-colors {{ $issueRowBg }}">
                                <td class="max-w-xs px-3 py-3 xl:px-4">
                                    <div class="break-words font-semibold text-ink">{{ $website->name }}</div>
                                    <div class="truncate font-mono text-xs text-ink-muted">{{ $website->domain }}</div>
                                </td>
                                <td class="px-3 py-3 xl:px-4">
                                    <div class="font-medium text-ink-secondary">{{ $categoryText }}</div>
                                    @if ($website->platform)
                                        <div class="text-xs text-ink-muted">{{ $website->platform }}</div>
                                    @elseif ($website->parent_region)
                                        <div class="text-xs text-ink-muted">{{ $website->parent_region }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap xl:px-4">
                                    <x-status-badge :status="$website->current_status" />
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-mono tabular-nums xl:px-4 {{ $website->current_status === 'degraded' ? 'font-semibold text-amber-700 dark:text-amber-400' : 'text-ink-secondary' }}">
                                    @if ($website->last_response_time_ms !== null)
                                        {{ round($website->last_response_time_ms) }} ms
                                    @else
                                        <span class="text-ink-muted">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-mono tabular-nums xl:px-4">
                                    @if ($website->ssl_days_left !== null)
                                        @if ($website->ssl_days_left < 0)
                                            <span class="text-sm font-semibold text-rose-700 dark:text-rose-400">
                                                Kedaluwarsa
                                            </span>
                                        @else
                                            <span class="text-sm {{ $website->ssl_days_left <= 14 ? 'font-semibold text-amber-700 dark:text-amber-400' : 'text-ink-secondary' }}">
                                                {{ $website->ssl_days_left }} hari
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-ink-muted">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap tabular-nums xl:px-4">
                                    @if ($website->posts_30d > 0 || $website->total_posts > 0 || $website->latest_post_at !== null)
                                        <div class="text-ink-secondary">{{ $website->posts_30d }} artikel</div>
                                        @if ($website->latest_post_at)
                                            <div class="font-mono text-xs text-ink-muted">
                                                {{ $website->latest_post_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-ink-muted">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-right print:hidden xl:px-4">
                                    <div class="inline-flex items-center justify-end gap-1.5 xl:gap-2">
                                        <a
                                            href="{{ route('status.show', $website->slug) }}"
                                            aria-label="Lihat riwayat {{ $website->name }}"
                                            class="inline-flex h-10 items-center justify-center rounded-lg border border-control bg-surface px-2.5 text-xs font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink xl:px-3"
                                        >
                                            Lihat Riwayat
                                        </a>
                                        <a
                                            href="{{ $website->url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            aria-label="Buka website {{ $website->name }} di tab baru"
                                            class="inline-flex h-10 items-center justify-center rounded-lg bg-brand px-2.5 text-xs font-medium text-white transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand-ink xl:px-3"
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
                <div class="border-t border-hairline px-4 py-3 print:hidden">
                    {{ $websites->links('vendor.pagination.tailwind-id') }}
                </div>
            @endif
        @endif
    </section>
@endsection
