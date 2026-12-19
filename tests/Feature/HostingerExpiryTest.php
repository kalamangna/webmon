<?php

namespace Tests\Feature;

use App\Notifications\CsirtIncidentNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HostingerExpiryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-12-19 08:00:00', 'Asia/Makassar'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_command_skips_when_tokens_are_not_configured(): void
    {
        config()->set('services.hostinger.tokens', []);
        Http::fake();
        Notification::fake();

        $this->artisan('pantau:check-hostinger')
            ->assertSuccessful();

        Http::assertNothingSent();
        Notification::assertNothingSent();
    }

    public function test_command_deduplicates_tokens_alerts_expiring_hosting_and_avoids_repeat_spam(): void
    {
        config()->set('services.hostinger.tokens', ['token-akun-1', 'token-akun-1-cadangan']);
        config()->set('services.hostinger.warning_days', [90, 30, 14, 7, 3, 1]);
        config()->set('services.telegram-bot-api.token', 'fake-tg-token');
        config()->set('services.telegram-bot-api.chat_id', '123456');

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/subscriptions' => Http::response([
                [
                    'id' => 'sub-soon',
                    'name' => 'Premium Web Hosting',
                    'status' => 'non_renewing',
                    'is_auto_renewed' => false,
                    'expires_at' => '2027-01-01T00:00:00Z',
                    'renewal_price' => 101880000,
                ],
                [
                    'id' => 'sub-far',
                    'name' => 'Premium Web Hosting',
                    'status' => 'non_renewing',
                    'is_auto_renewed' => false,
                    'expires_at' => '2030-05-26T22:03:18Z',
                    'renewal_price' => 101880000,
                ],
                [
                    'id' => 'sub-suspended',
                    'name' => 'Premium Web Hosting',
                    'status' => 'active',
                    'is_auto_renewed' => true,
                    'expires_at' => '2030-06-11T02:48:33Z',
                    'renewal_price' => 101880000,
                ],
            ]),
            'https://developers.hostinger.com/api/hosting/v1/orders*' => Http::response([
                'data' => [
                    ['id' => 1, 'subscription_id' => 'sub-soon', 'status' => 'active'],
                    ['id' => 2, 'subscription_id' => 'sub-far', 'status' => 'active'],
                    ['id' => 3, 'subscription_id' => 'sub-suspended', 'status' => 'suspended'],
                ],
            ]),
            'https://developers.hostinger.com/api/hosting/v1/websites*' => Http::response([
                'data' => [
                    ['domain' => 'desa-segera.desa.id', 'vhost_type' => 'main', 'order_id' => 1],
                    ['domain' => 'desa-aman.desa.id', 'vhost_type' => 'main', 'order_id' => 2],
                    ['domain' => 'desa-off.desa.id', 'vhost_type' => 'main', 'order_id' => 3],
                ],
            ]),
        ]);

        Notification::fake();

        $this->artisan('pantau:check-hostinger')
            ->expectsOutputToContain('2 peringatan hosting dikirim ke Telegram.')
            ->assertSuccessful();

        Notification::assertSentOnDemandTimes(CsirtIncidentNotification::class, 1);
        Notification::assertSentOnDemand(CsirtIncidentNotification::class, function (CsirtIncidentNotification $notification): bool {
            return $notification->severity === 'critical'
                && substr_count($notification->message, 'desa-segera.desa.id') === 1
                && substr_count($notification->message, 'desa-off.desa.id') === 1
                && ! str_contains($notification->message, 'desa-aman.desa.id');
        });

        // Pemanggilan ulang pada hari/ambang yang sama tidak boleh mengirim duplikat.
        $this->artisan('pantau:check-hostinger')
            ->expectsOutputToContain('Tidak ada peringatan hosting baru untuk dikirim.')
            ->assertSuccessful();

        Notification::assertSentOnDemandTimes(CsirtIncidentNotification::class, 1);
    }

    public function test_notify_test_sends_indonesian_summary_via_telegram(): void
    {
        config()->set('services.hostinger.tokens', ['token-akun-1']);
        config()->set('services.telegram-bot-api.token', 'fake-tg-token');
        config()->set('services.telegram-bot-api.chat_id', '123456');

        Http::fake([
            'https://developers.hostinger.com/api/billing/v1/subscriptions' => Http::response([
                [
                    'id' => 'sub-1',
                    'name' => 'Premium Web Hosting',
                    'status' => 'non_renewing',
                    'is_auto_renewed' => false,
                    'expires_at' => '2030-05-26T22:03:18Z',
                    'renewal_price' => 101880000,
                ],
            ]),
            'https://developers.hostinger.com/api/hosting/v1/orders*' => Http::response([
                'data' => [
                    ['id' => 1, 'subscription_id' => 'sub-1', 'status' => 'active'],
                ],
            ]),
            'https://developers.hostinger.com/api/hosting/v1/websites*' => Http::response([
                'data' => [
                    ['domain' => 'tompobulu.desa.id', 'vhost_type' => 'main', 'order_id' => 1],
                ],
            ]),
        ]);

        Notification::fake();

        $this->artisan('pantau:check-hostinger --notify-test')
            ->expectsOutputToContain('Ringkasan status hosting dikirim ke Telegram.')
            ->assertSuccessful();

        Notification::assertSentOnDemand(CsirtIncidentNotification::class, function (CsirtIncidentNotification $notification): bool {
            return $notification->title === 'RINGKASAN MASA AKTIF HOSTING'
                && str_contains($notification->message, 'tompobulu.desa.id')
                && str_contains($notification->message, '27 Mei 2030');
        });
    }
}
