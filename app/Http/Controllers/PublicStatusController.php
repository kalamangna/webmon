<?php

namespace App\Http\Controllers;

use App\Models\Website;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicStatusController extends Controller
{
    /**
     * Kolom publik yang aman ditampilkan tanpa data sensitif internal.
     */
    private const PUBLIC_COLUMNS = [
        'id',
        'name',
        'slug',
        'category',
        'parent_region',
        'domain',
        'url',
        'current_status',
        'last_http_code',
        'last_response_time_ms',
        'last_checked_at',
        'ssl_days_left',
        'ssl_expires_at',
        'posts_30d',
        'latest_post_at',
    ];

    /**
     * Menampilkan portal status kesehatan dan keaktifan website Pemkab Sinjai.
     */
    public function index(Request $request): View
    {
        $category = (string) $request->query('category', 'all');
        $region = trim((string) $request->query('region', ''));
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = Website::query()->where(function ($query) {
            $query->where('is_active', true)
                ->orWhere('current_status', 'unregistered');
        });

        $allWebsites = (clone $baseQuery)->get([
            'id',
            'category',
            'parent_region',
            'current_status',
            'last_response_time_ms',
            'last_checked_at',
        ]);

        $summary = [
            'total' => $allWebsites->count(),
            'online' => $allWebsites->where('current_status', 'online')->count(),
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

        $regions = $allWebsites
            ->when(in_array($category, ['opd', 'kecamatan', 'kelurahan', 'desa'], true), fn ($collection) => $collection->where('category', $category))
            ->pluck('parent_region')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $websitesQuery = (clone $baseQuery)->select(self::PUBLIC_COLUMNS);

        if (in_array($category, ['opd', 'kecamatan', 'kelurahan', 'desa'], true)) {
            $websitesQuery->where('category', $category);
        }

        if ($region !== '') {
            $websitesQuery->where('parent_region', $region);
        }

        if (in_array($status, ['online', 'degraded', 'offline', 'unregistered'], true)) {
            $websitesQuery->where('current_status', $status);
        }

        if ($search !== '') {
            $websitesQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%")
                    ->orWhere('parent_region', 'like', "%{$search}%");
            });
        }

        $websites = $websitesQuery
            ->orderByRaw("CASE current_status WHEN 'offline' THEN 1 WHEN 'degraded' THEN 2 WHEN 'online' THEN 3 WHEN 'unregistered' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();

        return view('public.status.index', [
            'websites' => $websites,
            'summary' => $summary,
            'categoryCounts' => $categoryCounts,
            'regions' => $regions,
            'filters' => [
                'category' => $category,
                'region' => $region,
                'status' => $status,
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
        $avgLatency24h = $total24h > 0
            ? round((float) ($logs24h->whereNotNull('response_time_ms')->avg('response_time_ms') ?? 0))
            : null;

        return view('public.status.show', [
            'website' => $website->only(self::PUBLIC_COLUMNS),
            'recentLogs' => $recentLogs,
            'uptimePercentage24h' => $uptimePercentage24h,
            'avgLatency24h' => $avgLatency24h,
        ]);
    }
}
