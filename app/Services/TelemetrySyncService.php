<?php

namespace App\Services;

use App\Models\IncidentAlert;
use App\Models\TelemetrySnapshot;
use App\Models\Website;
use App\Notifications\CsirtIncidentNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Throwable;

class TelemetrySyncService
{
    private const USER_AGENT = 'WebMonSinjai/1.0 (+https://webmon.sinjaikab.go.id)';

    private const INTERNAL_CMS_PLATFORMS = [
        'CMS Desa',
        'CMS Kelurahan',
        'CMS Kecamatan',
    ];

    /**
     * Menghubungi API website instansi/wilayah dan menyinkronkan data telemetri atau aktivitas konten.
     */
    public function sync(Website $website): array
    {
        if ($website->current_status === 'offline') {
            return [
                'status' => 'skipped',
                'website' => $website->name,
            ];
        }

        if ($website->platform === 'WordPress') {
            return $this->syncWordPress($website);
        }

        if ($website->platform === 'Blogger') {
            return $this->syncBlogger($website);
        }

        if (in_array($website->platform, self::INTERNAL_CMS_PLATFORMS, true) || filled($website->api_key)) {
            return $this->syncInternalCms($website);
        }

        if ($website->platform === 'CMS OPD') {
            return $this->syncSitemapArticles($website);
        }

        return [
            'status' => 'skipped',
            'website' => $website->name,
        ];
    }

    /**
     * Menyinkronkan jumlah artikel dan tanggal publikasi terbaru dari WordPress REST API atau RSS feed.
     */
    protected function syncWordPress(Website $website): array
    {
        try {
            $landing = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders(['User-Agent' => self::USER_AGENT])
                ->get($website->url);

            $effectiveUrl = (string) ($landing->effectiveUri() ?? $website->url);
            $baseUrl = rtrim((string) preg_replace('#/index\.php.*$#i', '', $effectiveUrl), '/');
            if ($baseUrl === '') {
                $baseUrl = rtrim($website->url, '/');
            }

            $restResult = $this->tryWordPressRest($baseUrl, false)
                ?? $this->tryWordPressRest($baseUrl, true);

            if ($restResult !== null) {
                $website->update($restResult);

                return [
                    'status' => 'success',
                    'website' => $website->name,
                    'posts_30d' => $restResult['posts_30d'],
                ];
            }

            $rssResult = $this->tryWordPressRssFeed($baseUrl);
            if ($rssResult !== null) {
                $website->update($rssResult);

                return [
                    'status' => 'success',
                    'website' => $website->name,
                    'posts_30d' => $rssResult['posts_30d'],
                ];
            }

            throw new \RuntimeException('WordPress REST API and RSS feed unavailable');
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'website' => $website->name,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Mencoba mengambil data artikel WordPress melalui /wp-json atau ?rest_route=.
     *
     * @return array{posts_30d: int, total_posts: int, latest_post_at: ?Carbon}|null
     */
    protected function tryWordPressRest(string $baseUrl, bool $useRestRoute): ?array
    {
        $endpoint = $useRestRoute ? "{$baseUrl}/" : "{$baseUrl}/wp-json/wp/v2/posts";
        $baseParams = [
            'per_page' => 1,
            '_fields' => 'id,date_gmt,date',
        ];
        if ($useRestRoute) {
            $baseParams['rest_route'] = '/wp/v2/posts';
        }

        $latestResponse = Http::timeout(10)
            ->connectTimeout(5)
            ->withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => 'application/json',
            ])
            ->get($endpoint, $baseParams);

        if (! $latestResponse->successful()) {
            return null;
        }

        $latestPosts = $latestResponse->json();
        if (! is_array($latestPosts) || ! array_is_list($latestPosts)) {
            return null;
        }

        $totalPosts = (int) ($latestResponse->header('X-WP-Total') ?: count($latestPosts));
        $firstDate = $latestPosts[0]['date_gmt'] ?? $latestPosts[0]['date'] ?? null;
        $latestPostAt = $firstDate ? Carbon::parse($firstDate, 'UTC') : null;

        $recentParams = [
            'per_page' => 1,
            '_fields' => 'id',
            'after' => now()->subDays(30)->toIso8601String(),
        ];
        if ($useRestRoute) {
            $recentParams['rest_route'] = '/wp/v2/posts';
        }

        $recentResponse = Http::timeout(10)
            ->connectTimeout(5)
            ->withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => 'application/json',
            ])
            ->get($endpoint, $recentParams);

        $posts30d = 0;
        if ($recentResponse->successful()) {
            $recentPosts = $recentResponse->json();
            if (is_array($recentPosts) && array_is_list($recentPosts)) {
                $posts30d = (int) ($recentResponse->header('X-WP-Total') ?: count($recentPosts));
            }
        }

        return [
            'posts_30d' => $posts30d,
            'total_posts' => $totalPosts,
            'latest_post_at' => $latestPostAt,
        ];
    }

    /**
     * Fallback membaca artikel terbaru dari feed RSS WordPress (/feed/).
     *
     * @return array{posts_30d: int, total_posts: int, latest_post_at: ?Carbon}|null
     */
    protected function tryWordPressRssFeed(string $baseUrl): ?array
    {
        $response = Http::timeout(10)
            ->connectTimeout(5)
            ->withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept' => 'application/rss+xml, application/xml, text/xml',
            ])
            ->get("{$baseUrl}/feed/");

        if (! $response->successful()) {
            return null;
        }

        $body = trim($response->body());
        if ($body === '' || ! str_contains($body, '<rss')) {
            return null;
        }

        $previousLibxml = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxml);

        if ($xml === false || ! isset($xml->channel->item)) {
            return null;
        }

        $cutoff = now()->subDays(30);
        $posts30d = 0;
        $totalItems = 0;
        $latestPostAt = null;

        foreach ($xml->channel->item as $item) {
            $totalItems++;
            $pubDateRaw = trim((string) ($item->pubDate ?? ''));
            if ($pubDateRaw === '') {
                continue;
            }

            $publishedAt = Carbon::parse($pubDateRaw);
            if (! $latestPostAt || $publishedAt->greaterThan($latestPostAt)) {
                $latestPostAt = $publishedAt;
            }
            if ($publishedAt->greaterThanOrEqualTo($cutoff)) {
                $posts30d++;
            }
        }

        return [
            'posts_30d' => $posts30d,
            'total_posts' => $totalItems,
            'latest_post_at' => $latestPostAt,
        ];
    }

    /**
     * Menyinkronkan jumlah artikel dan tanggal publikasi terbaru dari feed JSON Blogger.
     */
    protected function syncBlogger(Website $website): array
    {
        try {
            $endpoint = rtrim($website->url, '/').'/feeds/posts/default?alt=json&max-results=50';
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->get($endpoint);

            if (! $response->successful()) {
                throw new \RuntimeException("Blogger feed returned {$response->status()}");
            }

            $feed = $response->json('feed');
            if (! is_array($feed)) {
                throw new \RuntimeException('Invalid Blogger feed payload');
            }

            $entries = $feed['entry'] ?? [];
            $cutoff = now()->subDays(30);
            $posts30d = 0;
            $latestPostAt = null;

            foreach ($entries as $entry) {
                $publishedRaw = $entry['published']['$t'] ?? null;
                if (! $publishedRaw) {
                    continue;
                }

                $publishedAt = Carbon::parse($publishedRaw);
                if (! $latestPostAt || $publishedAt->greaterThan($latestPostAt)) {
                    $latestPostAt = $publishedAt;
                }
                if ($publishedAt->greaterThanOrEqualTo($cutoff)) {
                    $posts30d++;
                }
            }

            $totalPosts = (int) ($feed['openSearch$totalResults']['$t'] ?? count($entries));

            $website->update([
                'posts_30d' => $posts30d,
                'total_posts' => $totalPosts,
                'latest_post_at' => $latestPostAt,
            ]);

            return [
                'status' => 'success',
                'website' => $website->name,
                'posts_30d' => $posts30d,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'website' => $website->name,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Menyinkronkan aktivitas artikel dari sitemap.xml untuk CMS OPD yang memiliki daftar berita.
     */
    protected function syncSitemapArticles(Website $website): array
    {
        try {
            $endpoint = rtrim($website->url, '/').'/sitemap.xml';
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/xml, text/xml',
                ])
                ->get($endpoint);

            if (! $response->successful()) {
                return ['status' => 'skipped', 'website' => $website->name];
            }

            $body = trim($response->body());
            if ($body === '' || ! str_contains($body, '<urlset')) {
                return ['status' => 'skipped', 'website' => $website->name];
            }

            $previousLibxml = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxml);

            if ($xml === false || ! isset($xml->url)) {
                return ['status' => 'skipped', 'website' => $website->name];
            }

            $cutoff = now()->subDays(30);
            $posts30d = 0;
            $totalPosts = 0;
            $latestPostAt = null;

            foreach ($xml->url as $urlNode) {
                $loc = trim((string) ($urlNode->loc ?? ''));
                if (! preg_match('#/(detail_berita|berita/|artikel/|posts?/)#i', $loc)) {
                    continue;
                }

                $totalPosts++;
                $lastmodRaw = trim((string) ($urlNode->lastmod ?? ''));
                if ($lastmodRaw === '') {
                    continue;
                }

                $publishedAt = Carbon::parse($lastmodRaw);
                if (! $latestPostAt || $publishedAt->greaterThan($latestPostAt)) {
                    $latestPostAt = $publishedAt;
                }
                if ($publishedAt->greaterThanOrEqualTo($cutoff)) {
                    $posts30d++;
                }
            }

            if ($totalPosts === 0) {
                return ['status' => 'skipped', 'website' => $website->name];
            }

            $website->update([
                'posts_30d' => $posts30d,
                'total_posts' => $totalPosts,
                'latest_post_at' => $latestPostAt,
            ]);

            return [
                'status' => 'success',
                'website' => $website->name,
                'posts_30d' => $posts30d,
            ];
        } catch (Throwable) {
            return ['status' => 'skipped', 'website' => $website->name];
        }
    }

    /**
     * Menghubungi API internal CMS Desa atau Kelurahan untuk menyinkronkan telemetri penuh.
     */
    protected function syncInternalCms(Website $website): array
    {
        $endpoint = rtrim($website->url, '/').'/api/v1/internal/telemetry';
        $token = $website->api_key;

        try {
            $req = Http::timeout(15)
                ->connectTimeout(5)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ]);

            if ($token) {
                $req = $req->withToken($token);
            }

            $response = $req->get($endpoint);

            if (! $response->successful()) {
                throw new \RuntimeException("Telemetry request failed with status: {$response->status()}");
            }

            $data = $response->json();
            if (($data['status'] ?? '') !== 'success') {
                throw new \RuntimeException('Telemetry response did not indicate success');
            }

            // Simpan Snapshot Telemetri
            TelemetrySnapshot::create([
                'website_id' => $website->id,
                'payload' => $data,
                'recorded_at' => now(),
            ]);

            // Ekstrak Informasi Aplikasi
            $app = $data['app'] ?? [];
            $cmsVersion = $app['cms_version'] ?? null;
            $laravelVersion = $app['laravel_version'] ?? null;
            $phpVersion = $app['php_version'] ?? null;
            $debugMode = (bool) ($app['debug_mode'] ?? false);

            // Ekstrak Informasi Backup
            $backup = $data['backup'] ?? [];
            $latestBackupAt = isset($backup['latest_backup_at']) ? Carbon::parse($backup['latest_backup_at']) : null;
            $latestBackupSize = $backup['latest_backup_size_mb'] ?? null;
            $storageStatus = $backup['storage_status'] ?? [];

            // Evaluasi Status Backup
            $backupStatus = 'success';
            if (! $latestBackupAt) {
                $backupStatus = 'warning';
            } elseif ($latestBackupAt->diffInHours(now()) > 28) {
                $backupStatus = 'overdue';
            }

            // Ekstrak Informasi Aktivitas Konten
            $content = $data['content_activity'] ?? [];
            $latestPostAt = isset($content['latest_post_at']) ? Carbon::parse($content['latest_post_at']) : null;
            $posts30d = (int) ($content['posts_count_30d'] ?? 0);
            $totalPosts = (int) ($content['total_posts'] ?? 0);

            // Ekstrak Informasi Layanan & Penduduk
            $services = $data['services_summary'] ?? [];
            $pendingComplaints = (int) ($services['pending_complaints'] ?? 0);
            $pendingRequests = (int) ($services['pending_service_requests'] ?? 0);
            $totalCitizens = (int) ($services['total_citizens'] ?? 0);
            $totalFamilies = (int) ($services['total_families'] ?? 0);

            // Ekstrak Informasi Kesehatan Sistem
            $health = $data['system_health'] ?? [];
            $lastCronAt = isset($health['last_cron_executed_at']) ? Carbon::parse($health['last_cron_executed_at']) : null;

            // Perbarui data Website
            $website->update([
                'cms_version' => $cmsVersion,
                'laravel_version' => $laravelVersion,
                'php_version' => $phpVersion,
                'debug_mode_detected' => $debugMode,
                'latest_backup_at' => $latestBackupAt,
                'latest_backup_size_mb' => $latestBackupSize,
                'backup_status' => $backupStatus,
                'backup_storage_status' => $storageStatus,
                'latest_post_at' => $latestPostAt,
                'posts_30d' => $posts30d,
                'total_posts' => $totalPosts,
                'pending_complaints' => $pendingComplaints,
                'pending_service_requests' => $pendingRequests,
                'total_citizens' => $totalCitizens,
                'total_families' => $totalFamilies,
                'last_cron_executed_at' => $lastCronAt,
            ]);

            // Deteksi Peringatan: APP_DEBUG aktif di production
            if ($debugMode) {
                $debugMsg = "{$website->domain} • APP_DEBUG=true";
                $debugAlert = IncidentAlert::firstOrCreate(
                    [
                        'website_id' => $website->id,
                        'alert_type' => 'debug_mode',
                        'is_resolved' => false,
                    ],
                    [
                        'severity' => 'critical',
                        'message' => $debugMsg,
                        'notified_at' => now(),
                    ]
                );

                if ($debugAlert->wasRecentlyCreated) {
                    try {
                        Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                            ->notify(new CsirtIncidentNotification(
                                title: "Debug Aktif: {$website->name}",
                                message: $debugMsg,
                                severity: 'critical',
                                url: $website->url
                            ));
                    } catch (Throwable) {
                        // Abaikan error koneksi telegram
                    }
                }
            } else {
                IncidentAlert::where('website_id', $website->id)
                    ->where('alert_type', 'debug_mode')
                    ->where('is_resolved', false)
                    ->update([
                        'is_resolved' => true,
                        'resolved_at' => now(),
                    ]);
            }

            // Deteksi Peringatan: Backup overdue
            if ($backupStatus === 'overdue') {
                $this->recordOverdueBackupAlert($website, $latestBackupAt);
            } elseif ($backupStatus === 'success') {
                IncidentAlert::where('website_id', $website->id)
                    ->where('alert_type', 'backup_failed')
                    ->where('is_resolved', false)
                    ->update([
                        'is_resolved' => true,
                        'resolved_at' => now(),
                    ]);
            }

            return [
                'status' => 'success',
                'website' => $website->name,
                'cms_version' => $cmsVersion,
                'backup_status' => $backupStatus,
                'posts_30d' => $posts30d,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'website' => $website->name,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Memeriksa umur backup terakhir pada situs yang sedang offline (dead man's switch).
     */
    public function checkStaleBackupForOfflineWebsite(Website $website): bool
    {
        if (! $website->latest_backup_at) {
            return false;
        }

        if ($website->latest_backup_at->diffInHours(now()) <= 28) {
            return false;
        }

        if ($website->backup_status !== 'overdue') {
            $website->update(['backup_status' => 'overdue']);
        }

        $this->recordOverdueBackupAlert($website, $website->latest_backup_at, isOffline: true);

        return true;
    }

    protected function recordOverdueBackupAlert(Website $website, ?Carbon $latestBackupAt, bool $isOffline = false): void
    {
        $lastBackupWita = $latestBackupAt
            ? $latestBackupAt->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA'
            : '-';
        $backupMsg = "{$website->domain} • > 28 jam, terakhir {$lastBackupWita}";

        if ($isOffline) {
            $backupMsg .= ' • situs offline';
        }

        $backupAlert = IncidentAlert::firstOrCreate(
            [
                'website_id' => $website->id,
                'alert_type' => 'backup_failed',
                'is_resolved' => false,
            ],
            [
                'severity' => 'warning',
                'message' => $backupMsg,
                'notified_at' => now(),
            ]
        );

        if (! $backupAlert->wasRecentlyCreated) {
            return;
        }

        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                ->notify(new CsirtIncidentNotification(
                    title: "Backup Terlambat: {$website->name}",
                    message: $backupMsg,
                    severity: 'warning',
                    url: $website->url
                ));
        } catch (Throwable) {
            // Abaikan error koneksi telegram
        }
    }
}
