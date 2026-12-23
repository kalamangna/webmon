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
    $hasArticleTelemetry = $website['posts_30d'] > 0 || ($website['total_posts'] ?? 0) > 0 || $website['latest_post_at'] !== null;
    $articleDesc = $hasArticleTelemetry ? " {$website['posts_30d']} artikel dalam 30 hari terakhir." : '';
@endphp

@section('title', $website['name'].' - '.config('app.name', 'WebMon Sinjai'))
@section('canonical', route('status.show', $website['slug']))
@section('meta_description', "{$website['name']} ({$website['domain']}) berstatus {$statusText}.{$articleDesc}")

@section('content')

    <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
        <div class="min-w-0 flex-1">
            <a
                href="{{ route('status.index') }}"
                class="inline-flex h-11 items-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-600 print:hidden sm:h-10 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                Kembali ke Daftar
            </a>
            <h1 class="mt-4 break-words text-xl font-bold text-slate-900 sm:text-2xl dark:text-white">{{ $website['name'] }}</h1>
            <p class="mt-1 break-words text-sm text-slate-500 dark:text-slate-400">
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
            aria-label="Buka website {{ $website['name'] }} di tab baru"
            class="inline-flex h-11 w-full shrink-0 items-center justify-center rounded-lg bg-blue-600 px-4 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 print:hidden sm:h-10 sm:w-auto"
        >
            Buka Website
        </a>
    </div>

    <section class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4 sm:gap-4">
        <div class="min-w-0 rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status</p>
            <div class="mt-2">
                <x-status-badge :status="$website['current_status']" size="md" />
            </div>
        </div>

        <div class="min-w-0 rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Uptime 24 Jam</p>
            <p class="mt-2 text-lg font-bold tabular-nums text-slate-900 sm:text-xl lg:text-2xl dark:text-white">
                {{ $uptimePercentage24h !== null ? $uptimePercentage24h.'%' : '-' }}
            </p>
        </div>

        <div class="min-w-0 rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Rata-rata Latensi 24 Jam</p>
            <p class="mt-2 text-lg font-bold tabular-nums text-slate-900 sm:text-xl lg:text-2xl dark:text-white">
                {{ $avgLatency24h !== null ? $avgLatency24h.' ms' : '-' }}
            </p>
        </div>

        <div class="min-w-0 rounded-xl border border-slate-200 bg-white p-3.5 sm:p-4 dark:border-slate-800 dark:bg-slate-900">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Masa Aktif SSL</p>
            <p class="mt-2 break-words text-lg font-bold tabular-nums sm:text-xl lg:text-2xl {{ $website['ssl_days_left'] !== null && $website['ssl_days_left'] < 0 ? 'text-rose-600 dark:text-rose-400' : ($website['ssl_days_left'] !== null && $website['ssl_days_left'] <= 14 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-900 dark:text-white') }}">
                @if ($website['ssl_days_left'] === null)
                    -
                @elseif ($website['ssl_days_left'] < 0)
                    Kedaluwarsa ({{ abs($website['ssl_days_left']) }} hari lalu)
                @else
                    {{ $website['ssl_days_left'] }} hari
                @endif
            </p>
            @if (! empty($website['ssl_issuer']) || ! empty($website['ssl_expires_at']))
                <p class="mt-1 break-words text-xs text-slate-500 dark:text-slate-400">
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
                        Min {{ $minLatency24h }} ms • Rata-rata {{ $avgLatency24h }} ms • Maks {{ $maxLatency24h }} ms
                    </span>
                @endif
            </div>

            <div class="mt-4 overflow-x-auto pb-1">
                <svg
                    viewBox="0 0 1200 180"
                    class="block h-auto min-w-[600px] w-full sm:min-w-0"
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
            </div>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span>{{ $latencyChartPoints[0]['checked_at_label'] }}</span>
                <span class="order-last w-full text-center sm:order-none sm:w-auto">Skala 0–{{ $latencyMaxScale }} ms</span>
                <span>{{ $latencyChartPoints[count($latencyChartPoints) - 1]['checked_at_label'] }}</span>
            </div>
        </section>
    @endif

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Riwayat Pemeriksaan</h2>
            @if ($hasArticleTelemetry)
                <span class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $website['posts_30d'] }} artikel 30 hari
                    @if (! empty($website['latest_post_at']))
                        • {{ \Illuminate\Support\Carbon::parse($website['latest_post_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                    @endif
                </span>
            @endif
        </div>

        @if ($recentLogs->isEmpty())
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">Belum ada riwayat pemeriksaan.</p>
        @else
            @php
                $offlineBarCount = $recentLogs->where('is_online', false)->count();
                $slowBarCount = $recentLogs->filter(fn ($log) => $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs)->count();
                $onlineBarCount = max(0, $recentLogs->count() - $offlineBarCount - $slowBarCount);
                $barSummaryLabel = "Ringkasan {$recentLogs->count()} pemeriksaan terakhir: {$onlineBarCount} online, {$slowBarCount} lambat, {$offlineBarCount} gangguan.";
            @endphp
            <div class="mt-4 flex flex-wrap gap-1 sm:flex-nowrap" role="img" aria-label="{{ $barSummaryLabel }}">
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
                        aria-hidden="true"
                        class="h-6 w-2 rounded-sm sm:h-7 sm:w-auto sm:flex-1 {{ $barColor }}"
                    ></span>
                @endforeach
            </div>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                <span>Terlama ({{ $recentLogs->count() }} pemeriksaan)</span>
                @if ($uptimePercentage24h !== null)
                    <span class="hidden sm:inline">Ketersediaan 24 jam: {{ $uptimePercentage24h }}%</span>
                @endif
                <span>Terbaru</span>
            </div>

            <div class="mt-6 divide-y divide-slate-200 rounded-lg border border-slate-200 sm:hidden dark:divide-slate-800 dark:border-slate-800">
                @foreach ($recentLogs as $log)
                    @php
                        $isSlowLog = $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs;
                        $logStatus = ! $log->is_online ? 'offline' : ($isSlowLog ? 'degraded' : 'online');
                    @endphp
                    <div class="break-inside-avoid p-3">
                        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <span class="text-xs font-medium text-slate-800 dark:text-slate-200">
                                {{ $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                            </span>
                            <x-status-badge :status="$logStatus" class="shrink-0" />
                        </div>
                        <dl class="mt-2 flex items-center gap-4 text-xs tabular-nums text-slate-500 dark:text-slate-400">
                            <div>
                                <dt class="inline">HTTP:</dt>
                                <dd class="inline font-medium text-slate-700 dark:text-slate-300">{{ $log->http_status ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="inline">Latensi:</dt>
                                <dd class="inline font-medium text-slate-700 dark:text-slate-300">{{ $log->response_time_ms !== null ? round($log->response_time_ms).' ms' : '-' }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 hidden overflow-x-auto sm:block">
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
                                $logStatus = ! $log->is_online ? 'offline' : ($isSlowLog ? 'degraded' : 'online');
                            @endphp
                            <tr>
                                <td class="px-4 py-2.5 whitespace-nowrap text-slate-700 dark:text-slate-300">
                                    {{ $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <x-status-badge :status="$logStatus" />
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap tabular-nums text-slate-700 dark:text-slate-300">
                                    {{ $log->http_status ?? '-' }}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap tabular-nums text-slate-700 dark:text-slate-300">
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
