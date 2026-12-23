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
                class="inline-flex h-11 items-center rounded-lg border border-control bg-surface px-4 text-sm font-medium text-ink-secondary transition hover:bg-surface-subtle hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand-ink print:hidden sm:h-10"
            >
                Kembali ke Daftar
            </a>
            <h1 class="mt-4 break-words text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ $website['name'] }}</h1>
            <p class="mt-1 break-words text-sm text-ink-muted">
                <span class="font-mono">{{ $website['domain'] }}</span>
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
            class="inline-flex h-11 w-full shrink-0 items-center justify-center rounded-lg bg-brand px-4 text-sm font-medium text-white transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand-ink print:hidden sm:h-10 sm:w-auto"
        >
            Buka Website
        </a>
    </div>

    <section class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4 sm:gap-4">
        <div class="min-w-0 rounded-xl border border-hairline bg-surface p-3.5 sm:p-4">
            <p class="text-xs font-medium text-ink-muted">Status</p>
            <div class="mt-2">
                <x-status-badge :status="$website['current_status']" size="md" />
            </div>
        </div>

        <div class="min-w-0 rounded-xl border border-hairline bg-surface p-3.5 sm:p-4">
            <p class="text-xs font-medium text-ink-muted">Ketersediaan 24 Jam</p>
            <p class="mt-2 font-mono text-lg font-semibold tabular-nums text-ink sm:text-xl lg:text-2xl">
                {{ $uptimePercentage24h !== null ? $uptimePercentage24h.'%' : '-' }}
            </p>
        </div>

        <div class="min-w-0 rounded-xl border border-hairline bg-surface p-3.5 sm:p-4">
            <p class="text-xs font-medium text-ink-muted">Rata-rata Latensi 24 Jam</p>
            <p class="mt-2 font-mono text-lg font-semibold tabular-nums text-ink sm:text-xl lg:text-2xl">
                {{ $avgLatency24h !== null ? $avgLatency24h.' ms' : '-' }}
            </p>
        </div>

        <div class="min-w-0 rounded-xl border border-hairline bg-surface p-3.5 sm:p-4">
            <p class="text-xs font-medium text-ink-muted">Masa Aktif SSL</p>
            <p class="mt-2 break-words font-mono text-base font-semibold leading-snug tabular-nums sm:text-xl lg:text-2xl {{ $website['ssl_days_left'] !== null && $website['ssl_days_left'] < 0 ? 'text-rose-700 dark:text-rose-400' : ($website['ssl_days_left'] !== null && $website['ssl_days_left'] <= 14 ? 'text-amber-700 dark:text-amber-400' : 'text-ink') }}">
                @if ($website['ssl_days_left'] === null)
                    -
                @elseif ($website['ssl_days_left'] < 0)
                    Kedaluwarsa ({{ abs($website['ssl_days_left']) }} hari lalu)
                @else
                    {{ $website['ssl_days_left'] }} hari
                @endif
            </p>
            @if (! empty($website['ssl_issuer']) || ! empty($website['ssl_expires_at']))
                <p class="mt-1 break-words text-xs text-ink-muted">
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
        <section class="mt-6 rounded-xl border border-hairline bg-surface p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-ink">Tren Latensi</h2>
                @if ($minLatency24h !== null && $avgLatency24h !== null && $maxLatency24h !== null)
                    <span class="font-mono text-xs tabular-nums text-ink-muted">
                        Min {{ $minLatency24h }} ms • Rata-rata {{ $avgLatency24h }} ms • Maks {{ $maxLatency24h }} ms
                    </span>
                @endif
            </div>

            <div class="mt-4 overflow-x-auto pb-1">
                <svg
                    viewBox="0 0 1200 180"
                    class="block h-auto min-w-[480px] w-full sm:min-w-0"
                    role="img"
                    aria-label="Grafik tren latensi pemeriksaan terakhir"
                >
                    <line x1="16" y1="16" x2="1184" y2="16" stroke-width="1" class="stroke-hairline" />
                    <line x1="16" y1="90" x2="1184" y2="90" stroke-width="1" class="stroke-hairline" />
                    <line x1="16" y1="164" x2="1184" y2="164" stroke-width="1" class="stroke-hairline" />

                    @if ($slowLineY !== null)
                        <line
                            x1="16"
                            y1="{{ $slowLineY }}"
                            x2="1184"
                            y2="{{ $slowLineY }}"
                            stroke-width="1.5"
                            stroke-dasharray="4 4"
                            class="stroke-amber-500 dark:stroke-amber-400"
                        />
                    @endif

                    <polyline
                        fill="none"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="stroke-brand-ink"
                        points="{{ $latencyPolyline }}"
                    />

                    @foreach ($latencyChartPoints as $point)
                        @php
                            $dotClass = ! $point['is_online']
                                ? 'fill-rose-600 dark:fill-rose-400'
                                : ($point['is_slow'] ? 'fill-amber-500 dark:fill-amber-400' : 'fill-brand-ink');
                        @endphp
                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" class="{{ $dotClass }}">
                            <title>{{ $point['checked_at_label'] }} • {{ $point['ms'] }} ms</title>
                        </circle>
                    @endforeach
                </svg>
            </div>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 font-mono text-xs tabular-nums text-ink-muted">
                <span>{{ $latencyChartPoints[0]['checked_at_label'] }}</span>
                <span class="order-last w-full text-center sm:order-none sm:w-auto">Skala 0–{{ $latencyMaxScale }} ms</span>
                <span>{{ $latencyChartPoints[count($latencyChartPoints) - 1]['checked_at_label'] }}</span>
            </div>
            <p class="mt-1 text-center font-sans text-xs text-ink-muted sm:hidden print:hidden">Geser grafik ke samping.</p>
        </section>
    @endif

    <section class="mt-6 rounded-xl border border-hairline bg-surface p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-ink">Riwayat Pemeriksaan</h2>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                <span class="inline-flex items-center gap-1.5">
                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-emerald-600 dark:bg-emerald-500"></span>Online
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-amber-500"></span>Lambat
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span aria-hidden="true" class="h-2 w-2 rounded-full bg-rose-600 dark:bg-rose-500"></span>Gangguan
                </span>
                @if ($hasArticleTelemetry)
                    <span class="font-mono tabular-nums">
                        • {{ $website['posts_30d'] }} artikel 30 hari
                        @if (! empty($website['latest_post_at']))
                            • {{ \Illuminate\Support\Carbon::parse($website['latest_post_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                        @endif
                    </span>
                @endif
            </div>
        </div>

        @if ($recentLogs->isEmpty())
            <p class="mt-4 text-sm text-ink-muted">Belum ada riwayat pemeriksaan.</p>
        @else
            @php
                $offlineBarCount = $recentLogs->where('is_online', false)->count();
                $slowBarCount = $recentLogs->filter(fn ($log) => $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs)->count();
                $onlineBarCount = max(0, $recentLogs->count() - $offlineBarCount - $slowBarCount);
                $barSummaryLabel = "Ringkasan {$recentLogs->count()} pemeriksaan terakhir: {$onlineBarCount} online, {$slowBarCount} lambat, {$offlineBarCount} gangguan.";
            @endphp
            <div class="mt-4 grid grid-cols-12 gap-1 sm:flex sm:flex-nowrap" role="img" aria-label="{{ $barSummaryLabel }}">
                @foreach ($recentLogs->reverse() as $log)
                    @php
                        $isSlowBar = $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs;
                        $barColor = ! $log->is_online ? 'bg-rose-600 dark:bg-rose-500' : ($isSlowBar ? 'bg-amber-500' : 'bg-emerald-600 dark:bg-emerald-500');
                        $barStatusLabel = ! $log->is_online ? 'Gangguan' : ($isSlowBar ? 'Lambat' : 'Online');
                        $barTimeLabel = $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA';
                        $barTooltip = $log->response_time_ms !== null
                            ? "{$barTimeLabel} • {$barStatusLabel} • ".round($log->response_time_ms).' ms'
                            : "{$barTimeLabel} • {$barStatusLabel}";
                    @endphp
                    <span
                        title="{{ $barTooltip }}"
                        aria-hidden="true"
                        class="h-5 rounded-sm sm:h-7 sm:flex-1 {{ $barColor }}"
                    ></span>
                @endforeach
            </div>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
                <span>Terlama ({{ $recentLogs->count() }} pemeriksaan)</span>
                @if ($uptimePercentage24h !== null)
                    <span class="hidden font-mono tabular-nums sm:inline">Ketersediaan 24 jam: {{ $uptimePercentage24h }}%</span>
                @endif
                <span>Terbaru</span>
            </div>

            <div class="mt-6 divide-y divide-hairline rounded-lg border border-hairline sm:hidden">
                @foreach ($recentLogs as $log)
                    @php
                        $isSlowLog = $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs;
                        $logStatus = ! $log->is_online ? 'offline' : ($isSlowLog ? 'degraded' : 'online');
                    @endphp
                    <div class="break-inside-avoid p-3">
                        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <span class="font-mono text-xs tabular-nums text-ink-secondary">
                                {{ $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                            </span>
                            <x-status-badge :status="$logStatus" class="shrink-0" />
                        </div>
                        <dl class="mt-2 flex items-center gap-4 font-mono text-xs tabular-nums text-ink-muted">
                            <div>
                                <dt class="inline font-sans">HTTP:</dt>
                                <dd class="inline text-ink-secondary">{{ $log->http_status ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="inline font-sans">Latensi:</dt>
                                <dd class="inline text-ink-secondary">{{ $log->response_time_ms !== null ? round($log->response_time_ms).' ms' : '-' }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 hidden overflow-x-auto sm:block">
                <table class="min-w-full divide-y divide-hairline text-left text-sm">
                    <thead class="bg-surface-subtle text-xs font-semibold uppercase tracking-wide text-ink-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3">Waktu Pemeriksaan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Kode HTTP</th>
                            <th scope="col" class="px-4 py-3">Latensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($recentLogs as $log)
                            @php
                                $isSlowLog = $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs;
                                $logStatus = ! $log->is_online ? 'offline' : ($isSlowLog ? 'degraded' : 'online');
                            @endphp
                            <tr class="transition-colors hover:bg-surface-subtle">
                                <td class="px-4 py-2.5 whitespace-nowrap font-mono text-xs tabular-nums text-ink-secondary">
                                    {{ $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <x-status-badge :status="$logStatus" />
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap font-mono tabular-nums text-ink-secondary">
                                    {{ $log->http_status ?? '-' }}
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap font-mono tabular-nums text-ink-secondary">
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
