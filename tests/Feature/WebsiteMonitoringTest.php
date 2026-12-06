<?php

namespace Tests\Feature;

use App\Models\Website;
use App\Notifications\CsirtIncidentNotification;
use App\Services\TelemetrySyncService;
use App\Services\UptimeCheckerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WebsiteMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_uptime_checker_marks_website_online_when_http_is_200(): void
    {
        Http::fake([
            'https://diskominfo.sinjaikab.go.id*' => Http::response('OK', 200),
        ]);

        $website = Website::create([
            'name' => 'Dinas Komunikasi, Informatika dan Persandian',
            'slug' => 'diskominfo',
            'category' => 'opd',
            'domain' => 'diskominfo.sinjaikab.go.id',
            'url' => 'https://diskominfo.sinjaikab.go.id',
            'is_active' => true,
        ]);

        $service = new UptimeCheckerService;
        $result = $service->check($website);

        $this->assertEquals('online', $result['status']);
        $this->assertEquals(200, $result['http_code']);

        $website->refresh();
        $this->assertEquals('online', $website->current_status);
        $this->assertEquals(200, $website->last_http_code);
        $this->assertDatabaseHas('uptime_logs', [
            'website_id' => $website->id,
            'is_online' => true,
            'http_status' => 200,
        ]);
    }

    public function test_uptime_checker_creates_incident_alert_when_offline(): void
    {
        Http::fake([
            'https://diskominfo.sinjaikab.go.id*' => Http::response('Server Error', 500),
        ]);

        $website = Website::create([
            'name' => 'Dinas Komunikasi, Informatika dan Persandian',
            'slug' => 'diskominfo',
            'category' => 'opd',
            'domain' => 'diskominfo.sinjaikab.go.id',
            'url' => 'https://diskominfo.sinjaikab.go.id',
            'current_status' => 'online',
            'is_active' => true,
        ]);

        $service = new UptimeCheckerService;

        // Kegagalan pertama dan kedua tidak langsung memicu status offline/alert (anti false-positive)
        $firstResult = $service->check($website);
        $this->assertEquals('degraded', $firstResult['status']);

        $website->refresh();
        $secondResult = $service->check($website);
        $this->assertEquals('degraded', $secondResult['status']);

        $this->assertDatabaseMissing('incident_alerts', [
            'website_id' => $website->id,
            'alert_type' => 'down',
        ]);

        // Kegagalan ketiga beruntun baru memicu status offline dan incident alert
        $website->refresh();
        $thirdResult = $service->check($website);
        $this->assertEquals('offline', $thirdResult['status']);

        $this->assertDatabaseHas('incident_alerts', [
            'website_id' => $website->id,
            'alert_type' => 'down',
            'severity' => 'critical',
            'is_resolved' => false,
        ]);
    }

    public function test_telemetry_sync_updates_website_details(): void
    {
        Http::fake([
            'https://tompobulu.desa.id/api/v1/internal/telemetry' => Http::response([
                'status' => 'success',
                'app' => [
                    'name' => 'Website Desa Tompobulu',
                    'cms_version' => '1.28.4',
                    'laravel_version' => '12.0.0',
                    'php_version' => '8.3.10',
                    'debug_mode' => false,
                ],
                'backup' => [
                    'latest_backup_at' => now()->toIso8601String(),
                    'latest_backup_size_mb' => 25.4,
                    'storage_status' => ['local' => ['reachable' => true]],
                ],
                'content_activity' => [
                    'total_posts' => 50,
                    'posts_count_30d' => 6,
                    'latest_post_at' => now()->toIso8601String(),
                ],
                'services_summary' => [
                    'pending_complaints' => 1,
                    'pending_service_requests' => 2,
                    'total_citizens' => 2500,
                    'total_families' => 650,
                ],
                'system_health' => [
                    'database_connection' => true,
                    'storage_writable' => true,
                    'last_cron_executed_at' => now()->toIso8601String(),
                ],
            ], 200),
        ]);

        $website = Website::create([
            'name' => 'Desa Tompobulu',
            'slug' => 'desa-tompobulu',
            'category' => 'desa',
            'domain' => 'tompobulu.desa.id',
            'url' => 'https://tompobulu.desa.id',
            'api_key' => 'secret-test-token',
            'is_active' => true,
        ]);

        $service = new TelemetrySyncService;
        $result = $service->sync($website);

        $this->assertEquals('success', $result['status']);

        $website->refresh();
        $this->assertEquals('1.28.4', $website->cms_version);
        $this->assertEquals('success', $website->backup_status);
        $this->assertEquals(6, $website->posts_30d);
        $this->assertEquals(50, $website->total_posts);
        $this->assertEquals(1, $website->pending_complaints);
        $this->assertEquals(2500, $website->total_citizens);

        $this->assertDatabaseHas('telemetry_snapshots', [
            'website_id' => $website->id,
        ]);
    }

    public function test_uptime_checker_dispatches_telegram_notification_when_offline(): void
    {
        Notification::fake();

        config([
            'services.telegram-bot-api.token' => 'dummy-bot-token',
            'services.telegram-bot-api.chat_id' => '-100123456789',
        ]);

        Http::fake([
            'https://diskominfo.sinjaikab.go.id*' => Http::response('Server Error', 500),
        ]);

        $website = Website::create([
            'name' => 'Dinas Komunikasi, Informatika dan Persandian',
            'slug' => 'diskominfo',
            'category' => 'opd',
            'domain' => 'diskominfo.sinjaikab.go.id',
            'url' => 'https://diskominfo.sinjaikab.go.id',
            'current_status' => 'online',
            'is_active' => true,
        ]);

        $service = new UptimeCheckerService;
        $service->check($website);

        $website->refresh();
        $service->check($website);

        Notification::assertNothingSent();

        $website->refresh();
        $service->check($website);

        Notification::assertSentOnDemand(
            CsirtIncidentNotification::class,
            function ($notification) {
                return $notification->severity === 'critical';
            }
        );
    }

    public function test_uptime_checker_batch_runs_parallel_checks_and_prunes_old_logs(): void
    {
        Http::fake([
            'https://diskominfo.sinjaikab.go.id*' => Http::response('OK', 200),
            'https://tompobulu.desa.id*' => Http::response('OK', 200),
        ]);

        $siteA = Website::create([
            'name' => 'Diskominfo',
            'slug' => 'diskominfo',
            'category' => 'opd',
            'domain' => 'diskominfo.sinjaikab.go.id',
            'url' => 'https://diskominfo.sinjaikab.go.id',
            'ssl_checked_at' => now(),
            'is_active' => true,
        ]);

        $siteB = Website::create([
            'name' => 'Desa Tompobulu',
            'slug' => 'tompobulu',
            'category' => 'desa',
            'domain' => 'tompobulu.desa.id',
            'url' => 'https://tompobulu.desa.id',
            'ssl_checked_at' => now(),
            'is_active' => true,
        ]);

        $results = (new UptimeCheckerService)->checkBatch(collect([$siteA, $siteB]));

        $this->assertCount(2, $results);
        $this->assertEquals('online', $siteA->fresh()->current_status);
        $this->assertEquals('online', $siteB->fresh()->current_status);

        // Uji pemangkasan log > 30 hari
        $siteA->uptimeLogs()->create([
            'is_online' => true,
            'http_status' => 200,
            'response_time_ms' => 120,
            'checked_at' => now()->subDays(31),
        ]);

        $this->artisan('pantau:prune-logs')->assertExitCode(0);
        $this->assertEquals(1, $siteA->uptimeLogs()->count());
    }

    public function test_uptime_checker_marks_waf_protected_503_as_waf_protected_without_alert(): void
    {
        Notification::fake();

        Http::fake([
            'https://bijinangka.desa.id*' => Http::response('Checking browser', 503),
        ]);

        $website = Website::create([
            'name' => 'Desa Biji Nangka',
            'slug' => 'desa-biji-nangka',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Borong',
            'domain' => 'bijinangka.desa.id',
            'url' => 'https://bijinangka.desa.id',
            'is_active' => true,
            'is_waf_protected' => true,
        ]);

        $result = (new UptimeCheckerService)->check($website);

        $this->assertEquals('waf_protected', $result['status']);
        $this->assertEquals('waf_protected', $website->fresh()->current_status);
        $this->assertDatabaseHas('uptime_logs', [
            'website_id' => $website->id,
            'is_online' => true,
            'http_status' => 503,
        ]);
        Notification::assertNothingSent();
    }

    public function test_telemetry_sync_reads_wordpress_and_blogger_feeds(): void
    {
        Http::fake([
            'https://bappeda.sinjaikab.go.id' => Http::response('OK', 200),
            'https://bappeda.sinjaikab.go.id/wp-json/wp/v2/posts*after=*' => Http::response([['id' => 1]], 200, ['X-WP-Total' => '3']),
            'https://bappeda.sinjaikab.go.id/wp-json/wp/v2/posts*' => Http::response([['id' => 1, 'date_gmt' => now()->subDays(2)->toIso8601String()]], 200, ['X-WP-Total' => '42']),
            'https://itda.sinjaikab.go.id/feeds/posts/default*' => Http::response([
                'feed' => [
                    'openSearch$totalResults' => ['$t' => '120'],
                    'entry' => [
                        ['published' => ['$t' => now()->subDays(5)->toIso8601String()]],
                        ['published' => ['$t' => now()->subDays(45)->toIso8601String()]],
                    ],
                ],
            ], 200),
        ]);

        $wp = Website::create([
            'name' => 'Bappeda',
            'slug' => 'bappeda',
            'category' => 'opd',
            'platform' => 'WordPress',
            'domain' => 'bappeda.sinjaikab.go.id',
            'url' => 'https://bappeda.sinjaikab.go.id',
            'is_active' => true,
        ]);

        $blogger = Website::create([
            'name' => 'Inspektorat Daerah',
            'slug' => 'itda',
            'category' => 'opd',
            'platform' => 'Blogger',
            'domain' => 'itda.sinjaikab.go.id',
            'url' => 'https://itda.sinjaikab.go.id',
            'is_active' => true,
        ]);

        $service = new TelemetrySyncService;
        $wpResult = $service->sync($wp);
        $bloggerResult = $service->sync($blogger);

        $this->assertEquals('success', $wpResult['status']);
        $this->assertEquals(3, $wp->fresh()->posts_30d);
        $this->assertEquals(42, $wp->fresh()->total_posts);

        $this->assertEquals('success', $bloggerResult['status']);
        $this->assertEquals(1, $blogger->fresh()->posts_30d);
        $this->assertEquals(120, $blogger->fresh()->total_posts);

        $sideka = Website::create([
            'name' => 'Desa Biji Nangka',
            'slug' => 'desa-biji-nangka',
            'category' => 'desa',
            'platform' => 'SIDEKA-NG',
            'domain' => 'bijinangka.desa.id',
            'url' => 'https://bijinangka.desa.id',
            'current_status' => 'waf_protected',
            'is_active' => true,
        ]);

        $skippedResult = $service->sync($sideka);
        $this->assertEquals('skipped', $skippedResult['status']);

        $rssDateRecent = now()->subDays(3)->toRfc2822String();
        $rssDateOld = now()->subDays(40)->toRfc2822String();
        Http::fake([
            'https://diskopnaker.sinjaikab.go.id' => Http::response('OK', 200),
            'https://diskopnaker.sinjaikab.go.id/wp-json/*' => Http::response('Error', 500),
            'https://diskopnaker.sinjaikab.go.id/?rest_route=*' => Http::response('Error', 500),
            'https://diskopnaker.sinjaikab.go.id/feed/' => Http::response(
                "<?xml version=\"1.0\" encoding=\"UTF-8\"?><rss version=\"2.0\"><channel><item><title>A</title><pubDate>{$rssDateRecent}</pubDate></item><item><title>B</title><pubDate>{$rssDateOld}</pubDate></item></channel></rss>",
                200
            ),
        ]);

        $diskopnaker = Website::create([
            'name' => 'Diskopnaker',
            'slug' => 'diskopnaker',
            'category' => 'opd',
            'platform' => 'WordPress',
            'domain' => 'diskopnaker.sinjaikab.go.id',
            'url' => 'https://diskopnaker.sinjaikab.go.id',
            'is_active' => true,
        ]);

        $rssResult = $service->sync($diskopnaker);
        $this->assertEquals('success', $rssResult['status']);
        $this->assertEquals(1, $diskopnaker->fresh()->posts_30d);
        $this->assertEquals(2, $diskopnaker->fresh()->total_posts);

        $recentDay = now()->subDays(2)->format('Y-m-d');
        $oldDay = now()->subDays(45)->format('Y-m-d');
        Http::fake([
            'https://dukcapil.sinjaikab.go.id/sitemap.xml' => Http::response(
                "<?xml version=\"1.0\" encoding=\"UTF-8\"?><urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\"><url><loc>https://dukcapil.sinjaikab.go.id/</loc><lastmod>{$recentDay}</lastmod></url><url><loc>https://dukcapil.sinjaikab.go.id/detail_berita?slug=a</loc><lastmod>{$recentDay}</lastmod></url><url><loc>https://dukcapil.sinjaikab.go.id/detail_berita?slug=b</loc><lastmod>{$oldDay}</lastmod></url></urlset>",
                200
            ),
        ]);

        $dukcapil = Website::create([
            'name' => 'Disdukcapil',
            'slug' => 'dukcapil',
            'category' => 'opd',
            'platform' => 'CMS OPD',
            'domain' => 'dukcapil.sinjaikab.go.id',
            'url' => 'https://dukcapil.sinjaikab.go.id',
            'is_active' => true,
        ]);

        $sitemapResult = $service->sync($dukcapil);
        $this->assertEquals('success', $sitemapResult['status']);
        $this->assertEquals(1, $dukcapil->fresh()->posts_30d);
        $this->assertEquals(2, $dukcapil->fresh()->total_posts);
    }
}
