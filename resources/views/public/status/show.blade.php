@extends('layouts.public')

@php
    $statusText = match ($website['current_status']) {
        'online' => 'Online',
        'waf_protected' => 'Dilindungi WAF',
        'degraded' => 'Lambat',
        'offline' => 'Gangguan',
        'unregistered' => 'Belum Aktif',
        default => 'Belum Dicek',
    };
@endphp

@php
    $hasArticleTelemetry = $website['posts_30d'] > 0 || ($website['total_posts'] ?? 0) > 0 || $website['latest_post_at'] !== null;
    $articleDesc = $hasArticleTelemetry ? " Tercatat {$website['posts_30d']} artikel dalam 30 hari terakhir." : '';
@endphp

@section('title', $website['name'].' — '.config('app.name', 'WebMon Sinjai'))
@section('canonical', route('status.show', $website['slug']))
@section('meta_description', "Status {$statusText} {$website['name']} di {$website['domain']}.{$articleDesc}")

@section('content')

    <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <a
                href="{{ route('status.index') }}"
                class="inline-flex h-10 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                Kembali ke Daftar Status
            </a>
            <h1 class="mt-4 text-xl font-bold text-slate-900 sm:text-2xl dark:text-white">{{ $website['name'] }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $website['domain'] }}
                @if (! empty($website['parent_region']))
                    • {{ $website['parent_region'] }}
                @endif
                @if (! empty($website['platform']))
                    • {{ $website['platform'] }}
                @endif
            </p>
        </div>

        <a
            href="{{ $website['url'] }}"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 sm:w-auto"
        >
            Buka Website
        </a>
    </div>

    <section class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status Saat Ini</p>
            <div class="mt-2">
                <x-status-badge :status="$website['current_status']" size="md" />
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Ketersediaan 24 Jam</p>
            <p class="mt-2 text-xl font-bold text-slate-900 sm:text-2xl dark:text-white">
                {{ $uptimePercentage24h !== null ? $uptimePercentage24h.'%' : '-' }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Rata-rata Latensi 24 Jam</p>
            <p class="mt-2 text-xl font-bold text-slate-900 sm:text-2xl dark:text-white">
                {{ $avgLatency24h !== null ? $avgLatency24h.' ms' : '-' }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sisa Masa Aktif SSL</p>
            <p class="mt-2 text-xl font-bold sm:text-2xl {{ $website['ssl_days_left'] !== null && $website['ssl_days_left'] <= 14 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                {{ $website['ssl_days_left'] !== null ? $website['ssl_days_left'].' hari' : '-' }}
            </p>
            @if (! empty($website['ssl_issuer']) || ! empty($website['ssl_expires_at']))
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    @if (! empty($website['ssl_issuer']))
                        {{ $website['ssl_issuer'] }}
                    @endif
                    @if (! empty($website['ssl_issuer']) && ! empty($website['ssl_expires_at']))
                        •
                    @endif
                    @if (! empty($website['ssl_expires_at']))
                        Berakhir {{ \Illuminate\Support\Carbon::parse($website['ssl_expires_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                    @endif
                </p>
            @endif
        </div>
    </section>

    @if (count($latencyChartPoints) >= 2)
        <section class="mt-6 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Tren Latensi</h2>
                @if ($minLatency24h !== null && $avgLatency24h !== null && $maxLatency24h !== null)
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        Minimum {{ $minLatency24h }} ms • Rata-rata {{ $avgLatency24h }} ms • Maksimum {{ $maxLatency24h }} ms
                    </span>
                @endif
            </div>

            <svg
                viewBox="0 0 1200 180"
                class="mt-4 h-44 w-full"
                role="img"
                aria-label="Grafik tren latensi pemeriksaan terakhir"
            >
                <line x1="16" y1="16" x2="1184" y2="16" stroke-width="1" class="stroke-slate-200 dark:stroke-slate-800" />
                <line x1="16" y1="90" x2="1184" y2="90" stroke-width="1" class="stroke-slate-200 dark:stroke-slate-800" />
                <line x1="16" y1="164" x2="1184" y2="164" stroke-width="1" class="stroke-slate-200 dark:stroke-slate-800" />

                @if ($slowLineY !== null)
                    <line
                        x1="16"
                        y1="{{ $slowLineY }}"
                        x2="1184"
                        y2="{{ $slowLineY }}"
                        stroke-width="1.5"
                        stroke-dasharray="4 4"
                        class="stroke-amber-400 dark:stroke-amber-500"
                    />
                @endif

                <polyline
                    fill="none"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="stroke-blue-600 dark:stroke-blue-400"
                    points="{{ $latencyPolyline }}"
                />

                @foreach ($latencyChartPoints as $point)
                    @php
                        $dotClass = ! $point['is_online']
                            ? 'fill-rose-500'
                            : ($point['is_slow'] ? 'fill-amber-500' : 'fill-blue-600 dark:fill-blue-400');
                    @endphp
                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" class="{{ $dotClass }}">
                        <title>{{ $point['checked_at_label'] }} • {{ $point['ms'] }} ms</title>
                    </circle>
                @endforeach
            </svg>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span>{{ $latencyChartPoints[0]['checked_at_label'] }}</span>
                <span class="order-last w-full text-center sm:order-none sm:w-auto">Skala 0 sampai {{ $latencyMaxScale }} ms</span>
                <span>{{ $latencyChartPoints[count($latencyChartPoints) - 1]['checked_at_label'] }}</span>
            </div>
        </section>
    @endif

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Riwayat Pemeriksaan Terakhir</h2>
            @if ($hasArticleTelemetry)
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $website['posts_30d'] }} artikel dalam 30 hari terakhir
                    @if (! empty($website['latest_post_at']))
                        • Terakhir {{ \Illuminate\Support\Carbon::parse($website['latest_post_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                    @endif
                </span>
            @endif
        </div>

        @if ($recentLogs->isEmpty())
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">Belum ada riwayat pemeriksaan</p>
        @else
            <div class="mt-4 flex flex-wrap gap-1 sm:flex-nowrap" aria-label="Visualisasi status pemeriksaan terakhir">
                @foreach ($recentLogs->reverse() as $log)
                    @php
                        $isSlowBar = $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs;
                        $barColor = ! $log->is_online ? 'bg-rose-500' : ($isSlowBar ? 'bg-amber-500' : 'bg-emerald-500');
                        $barStatusLabel = ! $log->is_online ? 'Gangguan' : ($isSlowBar ? 'Lambat' : 'Online');
                        $barTimeLabel = $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA';
                        $barTooltip = $log->response_time_ms !== null
                            ? "{$barTimeLabel} • {$barStatusLabel} • ".round($log->response_time_ms).' ms'
                            : "{$barTimeLabel} • {$barStatusLabel}";
                    @endphp
                    <span
                        title="{{ $barTooltip }}"
                        class="h-6 w-2 rounded-sm sm:h-7 sm:w-auto sm:flex-1 {{ $barColor }}"
                    ></span>
                @endforeach
            </div>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span>{{ $recentLogs->count() }} pemeriksaan terakhir</span>
                @if ($uptimePercentage24h !== null)
                    <span class="hidden sm:inline">Ketersediaan 24 jam: {{ $uptimePercentage24h }}%</span>
                @endif
                <span>Terbaru</span>
            </div>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <tr>
                            <th scope="col" class="px-4 py-3">Waktu Pemeriksaan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Kode HTTP</th>
                            <th scope="col" class="px-4 py-3">Latensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($recentLogs as $log)
                            @php
                                $isSlowLog = $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs;
                                $logBadgeClass = ! $log->is_online
                                    ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300'
                                    : ($isSlowLog
                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                        : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300');
                                $logStatusLabel = ! $log->is_online ? 'Gangguan' : ($isSlowLog ? 'Lambat' : 'Online');
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5 whitespace-nowrap text-slate-700 dark:text-slate-300">
                                    {{ $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $logBadgeClass }}">
                                        {{ $logStatusLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap text-slate-700 dark:text-slate-300">
                                    {{ $log->http_status ?? '-' }}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap text-slate-700 dark:text-slate-300">
                                    {{ $log->response_time_ms !== null ? round($log->response_time_ms).' ms' : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
