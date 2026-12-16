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

@section('title', $website['name'].' — WebMon Sinjai')
@section('canonical', route('status.show', $website['slug']))
@section('meta_description', "Status {$statusText} {$website['name']} di {$website['domain']}.{$articleDesc}")

@section('content')

    <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <x-button :href="route('status.index')" variant="secondary" class="px-3.5">
                <svg class="h-4 w-4 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                <span>Kembali ke Daftar</span>
            </x-button>
            <h1 class="mt-4 text-xl font-semibold text-ink-primary sm:text-2xl">{{ $website['name'] }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $website['domain'] }}
                @if (! empty($website['parent_region']))
                    • {{ $website['parent_region'] }}
                @endif
                @if (! empty($website['platform']))
                    • {{ $website['platform'] }}
                @endif
            </p>
        </div>

        <x-button :href="$website['url']" variant="primary" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto">
            <span>Buka Website</span>
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 17 17 7M7 7h10v10" />
            </svg>
        </x-button>
    </div>

    @php
        $sslHint = null;
        if (! empty($website['ssl_issuer']) || ! empty($website['ssl_expires_at'])) {
            $parts = [];
            if (! empty($website['ssl_issuer'])) {
                $parts[] = $website['ssl_issuer'];
            }
            if (! empty($website['ssl_expires_at'])) {
                $parts[] = 'Berakhir '.\Illuminate\Support\Carbon::parse($website['ssl_expires_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y');
            }
            $sslHint = implode(' • ', $parts);
        }
    @endphp

    <section class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <x-card>
            <p class="text-xs font-medium text-ink-muted">Status</p>
            <div class="mt-2">
                <x-status-badge :status="$website['current_status']" size="md" />
            </div>
        </x-card>

        <x-stat-card
            label="Uptime 24 Jam"
            :value="$uptimePercentage24h !== null ? $uptimePercentage24h.'%' : '-'"
        />

        <x-stat-card
            label="Latensi 24 Jam"
            :value="$avgLatency24h !== null ? $avgLatency24h.' ms' : '-'"
        />

        <x-stat-card
            label="Masa Aktif SSL"
            :value="$website['ssl_days_left'] !== null ? $website['ssl_days_left'].' hari' : '-'"
            :hint="$sslHint"
            :variant="$website['ssl_days_left'] !== null && $website['ssl_days_left'] <= 14 ? 'warning' : 'default'"
        />
    </section>

    @if (count($latencyChartPoints) >= 2)
        <x-card class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-medium text-ink-primary">Tren Latensi</h2>
                @if ($minLatency24h !== null && $avgLatency24h !== null && $maxLatency24h !== null)
                    <span class="text-xs tabular-nums text-ink-muted">
                        Min {{ $minLatency24h }} ms • Rata {{ $avgLatency24h }} ms • Maks {{ $maxLatency24h }} ms
                    </span>
                @endif
            </div>

            <svg
                viewBox="0 0 1200 180"
                class="mt-4 h-44 w-full"
                role="img"
                aria-label="Grafik tren latensi pemeriksaan terakhir"
            >
                <line x1="16" y1="16" x2="1184" y2="16" stroke-width="1" class="stroke-zinc-200 dark:stroke-zinc-800" />
                <line x1="16" y1="90" x2="1184" y2="90" stroke-width="1" class="stroke-zinc-200 dark:stroke-zinc-800" />
                <line x1="16" y1="164" x2="1184" y2="164" stroke-width="1" class="stroke-zinc-200 dark:stroke-zinc-800" />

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

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums text-ink-muted">
                <span>{{ $latencyChartPoints[0]['checked_at_label'] }}</span>
                <span class="order-last w-full text-center sm:order-none sm:w-auto">Skala 0 sampai {{ $latencyMaxScale }} ms</span>
                <span>{{ $latencyChartPoints[count($latencyChartPoints) - 1]['checked_at_label'] }}</span>
            </div>
        </x-card>
    @endif

    <x-card class="mt-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-medium text-ink-primary">Riwayat Pemeriksaan</h2>
            @if ($hasArticleTelemetry)
                <span class="text-xs tabular-nums text-ink-muted">
                    {{ $website['posts_30d'] }} artikel 30 hari
                    @if (! empty($website['latest_post_at']))
                        • {{ \Illuminate\Support\Carbon::parse($website['latest_post_at'])->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y') }}
                    @endif
                </span>
            @endif
        </div>

        @if ($recentLogs->isEmpty())
            <p class="mt-4 text-sm text-ink-muted">Belum ada riwayat pemeriksaan</p>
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

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums text-zinc-500 dark:text-zinc-400">
                <span>{{ $recentLogs->count() }} pemeriksaan terakhir</span>
                @if ($uptimePercentage24h !== null)
                    <span class="hidden sm:inline">Ketersediaan 24 jam: {{ $uptimePercentage24h }}%</span>
                @endif
                <span>Terbaru</span>
            </div>

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200/80 text-left text-sm dark:divide-zinc-800/80">
                    <thead class="bg-zinc-50/80 text-xs font-medium text-zinc-500 dark:bg-zinc-900/50 dark:text-zinc-400">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Waktu Pemeriksaan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Kode HTTP</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Latensi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/80 dark:divide-zinc-800/80">
                        @foreach ($recentLogs as $log)
                            @php
                                $isSlowLog = $log->is_online && $log->response_time_ms !== null && $log->response_time_ms > $slowThresholdMs;
                                $logStatusKey = ! $log->is_online ? 'offline' : ($isSlowLog ? 'degraded' : 'online');
                            @endphp
                            <tr class="transition-colors duration-150 hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                                <td class="px-4 py-3 whitespace-nowrap tabular-nums text-zinc-700 dark:text-zinc-300">
                                    {{ $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <x-status-badge :status="$logStatusKey" />
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-zinc-700 dark:text-zinc-300">
                                    {{ $log->http_status ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right tabular-nums text-zinc-700 dark:text-zinc-300">
                                    {{ $log->response_time_ms !== null ? round($log->response_time_ms).' ms' : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection
