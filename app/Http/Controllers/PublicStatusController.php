<?php

namespace App\Http\Controllers;

use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicStatusController extends Controller
{
    private const SLOW_THRESHOLD_MS = 4000;

    /**
     * Kolom publik yang aman ditampilkan tanpa data sensitif internal.
     */
    private const PUBLIC_COLUMNS = [
        'id',
        'name',
        'slug',
        'category',
        'parent_region',
        'platform',
        'domain',
        'url',
        'current_status',
        'last_http_code',
        'last_response_time_ms',
        'last_checked_at',
        'ssl_issuer',
        'ssl_days_left',
        'ssl_expires_at',
        'posts_30d',
        'total_posts',
        'latest_post_at',
    ];

    /**
     * Menampilkan portal status kesehatan dan keaktifan website Pemkab Sinjai.
     */
    public function index(Request $request): View
    {
        $validCategories = ['opd', 'kecamatan', 'kelurahan', 'desa'];
        $validStatuses = ['online', 'waf_protected', 'degraded', 'offline', 'unregistered'];
        $validSorts = ['status', 'latency_asc', 'latency_desc', 'posts_desc', 'name_asc'];

        $rawCategory = (string) $request->query('category', 'all');
        $rawStatus = (string) $request->query('status', 'all');
        $rawSort = (string) $request->query('sort', 'status');

        $category = in_array($rawCategory, $validCategories, true) ? $rawCategory : 'all';
        $status = in_array($rawStatus, $validStatuses, true) ? $rawStatus : 'all';
        $sort = in_array($rawSort, $validSorts, true) ? $rawSort : 'status';
        $platform = mb_substr(trim((string) $request->query('platform', '')), 0, 60);
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 100);

        $baseQuery = Website::query()->where(function ($query) {
            $query->where('is_active', true)
                ->orWhere('current_status', 'unregistered');
        });

        $allWebsites = (clone $baseQuery)->get([
            'id',
            'category',
            'platform',
            'current_status',
            'last_response_time_ms',
            'last_checked_at',
        ]);

        $summary = [
            'total' => $allWebsites->count(),
            'online' => $allWebsites->where('current_status', 'online')->count(),
            'waf_protected' => $allWebsites->where('current_status', 'waf_protected')->count(),
            'degraded' => $allWebsites->where('current_status', 'degraded')->count(),
            'offline' => $allWebsites->where('current_status', 'offline')->count(),
            'unregistered' => $allWebsites->where('current_status', 'unregistered')->count(),
            'avg_latency_ms' => round((float) ($allWebsites->whereNotNull('last_response_time_ms')->avg('last_response_time_ms') ?? 0)),
            'last_checked_at' => $allWebsites->max('last_checked_at'),
        ];

        $categoryCounts = [
            'all' => $allWebsites->count(),
            'opd' => $allWebsites->where('category', 'opd')->count(),
            'kecamatan' => $allWebsites->where('category', 'kecamatan')->count(),
            'kelurahan' => $allWebsites->where('category', 'kelurahan')->count(),
            'desa' => $allWebsites->where('category', 'desa')->count(),
        ];

        $platforms = $allWebsites
            ->when(in_array($category, ['opd', 'kecamatan', 'kelurahan', 'desa'], true), fn ($collection) => $collection->where('category', $category))
            ->pluck('platform')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $websitesQuery = (clone $baseQuery)->select(self::PUBLIC_COLUMNS);

        if (in_array($category, ['opd', 'kecamatan', 'kelurahan', 'desa'], true)) {
            $websitesQuery->where('category', $category);
        }

        if (in_array($status, ['online', 'waf_protected', 'degraded', 'offline', 'unregistered'], true)) {
            $websitesQuery->where('current_status', $status);
        }

        if ($platform !== '') {
            $websitesQuery->where('platform', $platform);
        }

        if ($search !== '') {
            // Escape wildcard LIKE agar input seperti "%" atau "_" dicari secara literal.
            $escapedSearch = addcslashes($search, '%_\\');

            $websitesQuery->where(function ($query) use ($escapedSearch) {
                $query->where('name', 'like', "%{$escapedSearch}%")
                    ->orWhere('domain', 'like', "%{$escapedSearch}%")
                    ->orWhere('parent_region', 'like', "%{$escapedSearch}%")
                    ->orWhere('platform', 'like', "%{$escapedSearch}%");
            });
        }

        match ($sort) {
            'latency_asc' => $websitesQuery->orderByRaw('last_response_time_ms IS NULL, last_response_time_ms ASC')->orderBy('name'),
            'latency_desc' => $websitesQuery->orderByRaw('last_response_time_ms IS NULL, last_response_time_ms DESC')->orderBy('name'),
            'posts_desc' => $websitesQuery->orderByDesc('posts_30d')->orderBy('name'),
            'name_asc' => $websitesQuery->orderBy('name'),
            default => $websitesQuery
                ->orderByRaw("CASE current_status WHEN 'offline' THEN 1 WHEN 'degraded' THEN 2 WHEN 'online' THEN 3 WHEN 'waf_protected' THEN 4 WHEN 'unregistered' THEN 5 ELSE 6 END")
                ->orderBy('name'),
        };

        $websites = $websitesQuery->paginate(25)->withQueryString();

        return view('public.status.index', [
            'websites' => $websites,
            'summary' => $summary,
            'categoryCounts' => $categoryCounts,
            'platforms' => $platforms,
            'filters' => [
                'category' => $category,
                'status' => $status,
                'platform' => $platform,
                'sort' => $sort,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Menampilkan riwayat uptime dan status SSL publik untuk satu website.
     */
    public function show(Website $website): View
    {
        abort_unless($website->is_active || $website->current_status === 'unregistered', 404);

        $recentLogs = $website->uptimeLogs()
            ->select(['id', 'website_id', 'is_online', 'http_status', 'response_time_ms', 'checked_at'])
            ->latest('checked_at')
            ->limit(48)
            ->get();

        $logs24h = $website->uptimeLogs()
            ->where('checked_at', '>=', now()->subDay())
            ->get(['is_online', 'response_time_ms']);

        $total24h = $logs24h->count();
        $uptimePercentage24h = $total24h > 0
            ? round(($logs24h->where('is_online', true)->count() / $total24h) * 100, 1)
            : null;
        $latencies24h = $logs24h->pluck('response_time_ms')->filter(fn ($value) => $value !== null);
        $avgLatency24h = $latencies24h->isNotEmpty()
            ? round((float) $latencies24h->avg())
            : null;
        $minLatency24h = $latencies24h->isNotEmpty()
            ? round((float) $latencies24h->min())
            : null;
        $maxLatency24h = $latencies24h->isNotEmpty()
            ? round((float) $latencies24h->max())
            : null;

        $chartLogs = $recentLogs
            ->reverse()
            ->filter(fn ($log) => $log->response_time_ms !== null)
            ->values();

        $latencyMaxScale = $chartLogs->isNotEmpty()
            ? max(500, (int) ceil(((float) $chartLogs->max('response_time_ms')) / 100) * 100)
            : 500;

        $chartCount = $chartLogs->count();
        $latencyChartPoints = $chartLogs->map(function ($log, int $index) use ($chartCount, $latencyMaxScale) {
            $x = $chartCount > 1 ? round(16 + ($index / ($chartCount - 1)) * 1168, 1) : 600.0;
            $ms = round((float) $log->response_time_ms);
            $y = round(164 - (min($ms, $latencyMaxScale) / $latencyMaxScale) * 148, 1);

            return [
                'x' => $x,
                'y' => $y,
                'ms' => $ms,
                'is_online' => (bool) $log->is_online,
                'is_slow' => $ms > self::SLOW_THRESHOLD_MS,
                'checked_at_label' => $log->checked_at->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA',
            ];
        })->all();

        $latencyPolyline = implode(' ', array_map(
            fn (array $point) => "{$point['x']},{$point['y']}",
            $latencyChartPoints
        ));

        $slowLineY = $latencyMaxScale >= self::SLOW_THRESHOLD_MS
            ? round(164 - (self::SLOW_THRESHOLD_MS / $latencyMaxScale) * 148, 1)
            : null;

        return view('public.status.show', [
            'website' => $website->only(self::PUBLIC_COLUMNS),
            'recentLogs' => $recentLogs,
            'uptimePercentage24h' => $uptimePercentage24h,
            'avgLatency24h' => $avgLatency24h,
            'minLatency24h' => $minLatency24h,
            'maxLatency24h' => $maxLatency24h,
            'latencyChartPoints' => $latencyChartPoints,
            'latencyPolyline' => $latencyPolyline,
            'latencyMaxScale' => $latencyMaxScale,
            'slowLineY' => $slowLineY,
            'slowThresholdMs' => self::SLOW_THRESHOLD_MS,
        ]);
    }
}
