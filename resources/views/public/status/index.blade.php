@extends('layouts.public')

@section('title', config('app.name', 'Monitoring Website Pemkab Sinjai'))

@section('content')
    @php
        $categoryLabels = [
            'all' => 'Semua',
            'opd' => 'OPD',
            'kecamatan' => 'Kecamatan',
            'kelurahan' => 'Kelurahan',
            'desa' => 'Desa',
        ];
    @endphp

    <section aria-label="Ringkasan Status" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Website Terpantau</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $summary['total'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Instansi dan wilayah aktif</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status Online</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $summary['online'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Dapat diakses normal</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Perlu Perhatian</p>
            <p class="mt-2 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $summary['degraded'] + $summary['offline'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ $summary['offline'] }} gangguan, {{ $summary['degraded'] }} lambat, {{ $summary['unregistered'] }} belum aktif
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Rata-rata Latensi</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $summary['avg_latency_ms'] }} ms</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                @if ($summary['last_checked_at'])
                    Pembaruan {{ \Illuminate\Support\Carbon::parse($summary['last_checked_at'])->setTimezone('Asia/Makassar')->translatedFormat('d M Y, H:i') }} WITA
                @else
                    Belum ada pemeriksaan
                @endif
            </p>
        </div>
    </section>

    <section class="mt-6 flex flex-wrap gap-2" aria-label="Filter Kategori Instansi">
        @foreach ($categoryLabels as $key => $label)
            @php
                $isActiveTab = $filters['category'] === $key;
                $tabParams = array_filter([
                    'category' => $key === 'all' ? null : $key,
                    'region' => $filters['region'] !== '' ? $filters['region'] : null,
                    'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                    'search' => $filters['search'] !== '' ? $filters['search'] : null,
                ]);
            @endphp
            <a
                href="{{ route('status.index', $tabParams) }}"
                class="inline-flex h-10 items-center gap-2 rounded-lg border px-4 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-emerald-600 {{ $isActiveTab ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800' }}"
            >
                <span>{{ $label }}</span>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $isActiveTab ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                    {{ $categoryCounts[$key] ?? 0 }}
                </span>
            </a>
        @endforeach
    </section>

    <section class="mt-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <form method="GET" action="{{ route('status.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <input type="hidden" name="category" value="{{ $filters['category'] }}">

            <div class="lg:col-span-2">
                <label for="search" class="sr-only">Cari nama instansi atau domain</label>
                <input
                    id="search"
                    name="search"
                    type="text"
                    value="{{ $filters['search'] }}"
                    placeholder="tompobulu.desa.id atau Dinas Kominfo"
                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500"
                >
            </div>

            <div class="relative">
                <label for="region" class="sr-only">Filter wilayah</label>
                <select
                    id="region"
                    name="region"
                    class="h-10 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3 pr-9 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                >
                    <option value="">Semua Wilayah</option>
                    @foreach ($regions as $regionOption)
                        <option value="{{ $regionOption }}" @selected($filters['region'] === $regionOption)>
                            {{ $regionOption }}
                        </option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="relative">
                <label for="status" class="sr-only">Filter status koneksi</label>
                <select
                    id="status"
                    name="status"
                    class="h-10 w-full appearance-none rounded-lg border border-slate-300 bg-white pl-3 pr-9 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                >
                    <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                    <option value="online" @selected($filters['status'] === 'online')>Online</option>
                    <option value="degraded" @selected($filters['status'] === 'degraded')>Lambat</option>
                    <option value="offline" @selected($filters['status'] === 'offline')>Gangguan</option>
                    <option value="unregistered" @selected($filters['status'] === 'unregistered')>Belum Aktif</option>
                </select>
                <svg class="pointer-events-none absolute inset-y-0 right-3 my-auto h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex h-10 flex-1 items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-medium text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600"
                >
                    Filter
                </button>
                <a
                    href="{{ route('status.index') }}"
                    class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    Reset
                </a>
            </div>
        </form>
    </section>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        @if ($websites->isEmpty())
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300">
                    Belum ada website yang sesuai dengan filter pencarian
                </p>
                <div class="mt-4">
                    <a
                        href="{{ route('status.index') }}"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-emerald-600 px-4 text-sm font-medium text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600"
                    >
                        Reset
                    </a>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th scope="col" class="px-4 py-3">Instansi dan Domain</th>
                            <th scope="col" class="px-4 py-3">Kategori</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Latensi</th>
                            <th scope="col" class="px-4 py-3">Sertifikat SSL</th>
                            <th scope="col" class="px-4 py-3">Berita 30 Hari</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($websites as $website)
                            @php
                                $statusBadge = match ($website->current_status) {
                                    'online' => ['label' => 'Online', 'class' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'],
                                    'degraded' => ['label' => 'Lambat', 'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'],
                                    'offline' => ['label' => 'Gangguan', 'class' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300'],
                                    'unregistered' => ['label' => 'Belum Aktif', 'class' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'],
                                    default => ['label' => 'Belum Dicek', 'class' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'],
                                };

                                $categoryText = match ($website->category) {
                                    'opd' => 'OPD',
                                    'kecamatan' => 'Kecamatan',
                                    'kelurahan' => 'Kelurahan',
                                    'desa' => 'Desa',
                                    default => ucfirst($website->category),
                                };
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $website->name }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $website->domain }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $categoryText }}</div>
                                    @if ($website->parent_region)
                                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $website->parent_region }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusBadge['class'] }}">
                                        {{ $statusBadge['label'] }}
                                    </span>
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
                                    <div class="text-slate-800 dark:text-slate-200">{{ $website->posts_30d }} artikel</div>
                                    @if ($website->latest_post_at)
                                        <div class="text-xs text-slate-500 dark:text-slate-400">
                                            Terakhir {{ $website->latest_post_at->setTimezone('Asia/Makassar')->translatedFormat('d M Y') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('status.show', $website->slug) }}"
                                            class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                        >
                                            Lihat Riwayat
                                        </a>
                                        <a
                                            href="{{ $website->url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-10 items-center justify-center rounded-lg bg-emerald-600 px-3 text-xs font-medium text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600"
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
        @endif
    </section>
@endsection
