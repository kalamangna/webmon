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

        return [
            'status' => 'skipped',
            'website' => $website->name,
        ];
    }

    /**
     * Menyinkronkan jumlah artikel dan tanggal publikasi terbaru dari WordPress REST API.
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

            $latestResponse = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/wp-json/wp/v2/posts", [
                    'per_page' => 1,
                    '_fields' => 'id,date_gmt,date',
                ]);

            if (! $latestResponse->successful()) {
                throw new \RuntimeException("WordPress REST API returned {$latestResponse->status()}");
            }

            $latestPosts = $latestResponse->json();
            if (! is_array($latestPosts)) {
                throw new \RuntimeException('Invalid WordPress REST API response');
            }

            $totalPosts = (int) ($latestResponse->header('X-WP-Total') ?: count($latestPosts));
            $firstDate = $latestPosts[0]['date_gmt'] ?? $latestPosts[0]['date'] ?? null;
            $latestPostAt = $firstDate ? Carbon::parse($firstDate, 'UTC') : null;

            $recentResponse = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders([
                    'User-Agent' => self::USER_AGENT,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/wp-json/wp/v2/posts", [
                    'per_page' => 1,
                    '_fields' => 'id',
                    'after' => now()->subDays(30)->toIso8601String(),
                ]);

            $posts30d = 0;
            if ($recentResponse->successful() && is_array($recentResponse->json())) {
                $posts30d = (int) ($recentResponse->header('X-WP-Total') ?: count($recentResponse->json()));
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
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'website' => $website->name,
                'error' => $e->getMessage(),
            ];
        }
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
                $lastBackupWita = $latestBackupAt
                    ? $latestBackupAt->copy()->setTimezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y, H:i').' WITA'
                    : '-';
                $backupMsg = "{$website->domain} • > 28 jam, terakhir {$lastBackupWita}";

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

                if ($backupAlert->wasRecentlyCreated) {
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
}
