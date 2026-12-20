<?php

namespace Tests\Feature;

use App\Models\IncidentAlert;
use App\Models\Website;
use App\Notifications\CsirtIncidentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BackupExpiryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-20 08:00:00', 'Asia/Makassar'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hostinger_alert_includes_latest_backup_and_google_drive_status(): void
    {
        config()->set('services.hostinger.tokens', ['token-akun-1']);
        config()->set('services.hostinger.warning_days', [90, 30, 14, 7, 3, 1]);
        config()->set('services.telegram-bot-api.token', 'fake-tg-token');
        config()->set('services.telegram-bot-api.chat_id', '123456');

        Website::create([
            'name' => 'Desa Tompobulu',
            'slug' => 'desa-tompobulu',
            'category' => 'desa',
            'domain' => 'tompobulu.desa.id',
            'url' => 'https://tompobulu.desa.id',
            'current_status' => 'online',
            'is_active' => true,
            'latest_backup_at' => Carbon::parse('2026-12-19 02:00:00', 'Asia/Makassar'),
            'backup_status' => 'success',
            'backup_storage_status' => [
                'local' => ['reachable' => true],
                'google' => ['reachable' => true],
            ],
        ]);

        Website::create([
            'name' => 'Desa Tanpa Backup',
            'slug' => 'desa-tanpa-backup',
            'category' => 'desa',
            'domain' => 'tanpa-backup.desa.id',
            'url' => 'https://tanpa-backup.desa.id',
            'current_status' => 'online',
            'is_active' => true,
            'backup_storage_status' => [
                'local' => ['reachable' => true],
                'google' => ['reachable' => false],
            ],
        ]);

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/subscriptions' => Http::response([
                [
                    'id' => 'sub-1',
                    'name' => 'Premium Web Hosting',
                    'status' => 'non_renewing',
                    'is_auto_renewed' => false,
                    'expires_at' => '2027-01-01T00:00:00Z',
                ],
                [
                    'id' => 'sub-2',
                    'name' => 'Premium Web Hosting',
                    'status' => 'non_renewing',
                    'is_auto_renewed' => false,
                    'expires_at' => '2027-01-02T00:00:00Z',
                ],
            ]),
            'https://developers.hostinger.com/api/hosting/v1/orders*' => Http::response([
                'data' => [
                    ['id' => 1, 'subscription_id' => 'sub-1', 'status' => 'active'],
                    ['id' => 2, 'subscription_id' => 'sub-2', 'status' => 'active'],
                ],
            ]),
            'https://developers.hostinger.com/api/hosting/v1/websites*' => Http::response([
                'data' => [
                    ['domain' => 'tompobulu.desa.id', 'vhost_type' => 'main', 'order_id' => 1],
                    ['domain' => 'tanpa-backup.desa.id', 'vhost_type' => 'main', 'order_id' => 2],
                ],
            ]),
        ]);

        Notification::fake();

        $this->artisan('pantau:check-hostinger')
            ->assertSuccessful();

        Notification::assertSentOnDemand(CsirtIncidentNotification::class, function (CsirtIncidentNotification $notification): bool {
            return str_contains($notification->message, 'tompobulu.desa.id')
                && str_contains($notification->message, 'backup 19 Des 2026')
                && str_contains($notification->message, 'gdrive aktif')
                && str_contains($notification->message, 'tanpa-backup.desa.id')
                && str_contains($notification->message, 'belum ada backup')
                && str_contains($notification->message, 'gdrive bermasalah');
        });
    }

    public function test_sync_telemetry_flags_stale_backup_when_website_is_offline(): void
    {
        config()->set('services.telegram-bot-api.token', 'fake-tg-token');
        config()->set('services.telegram-bot-api.chat_id', '123456');

        $staleSite = Website::create([
            'name' => 'Desa Suspend',
            'slug' => 'desa-suspend',
            'category' => 'desa',
            'platform' => 'CMS Desa',
            'domain' => 'suspend.desa.id',
            'url' => 'https://suspend.desa.id',
            'current_status' => 'offline',
            'is_active' => true,
            'latest_backup_at' => now()->subHours(30),
            'backup_status' => 'success',
        ]);

        $freshOfflineSite = Website::create([
            'name' => 'Desa Baru Mati',
            'slug' => 'desa-baru-mati',
            'category' => 'desa',
            'platform' => 'CMS Desa',
            'domain' => 'baru-mati.desa.id',
            'url' => 'https://baru-mati.desa.id',
            'current_status' => 'offline',
            'is_active' => true,
            'latest_backup_at' => now()->subHours(6),
            'backup_status' => 'success',
        ]);

        Notification::fake();

        $this->artisan('pantau:sync-telemetry')
            ->assertSuccessful();

        $this->assertSame('overdue', $staleSite->fresh()->backup_status);
        $this->assertSame('success', $freshOfflineSite->fresh()->backup_status);
        $this->assertSame(1, IncidentAlert::where('website_id', $staleSite->id)->where('alert_type', 'backup_failed')->count());

        Notification::assertSentOnDemandTimes(CsirtIncidentNotification::class, 1);
        Notification::assertSentOnDemand(CsirtIncidentNotification::class, function (CsirtIncidentNotification $notification): bool {
            return $notification->title === 'Backup Terlambat: Desa Suspend'
                && str_contains($notification->message, 'suspend.desa.id')
                && str_contains($notification->message, 'situs offline');
        });

        // Pemanggilan ulang tidak boleh mengirim notifikasi duplikat.
        $this->artisan('pantau:sync-telemetry')
            ->assertSuccessful();

        Notification::assertSentOnDemandTimes(CsirtIncidentNotification::class, 1);
    }
}
