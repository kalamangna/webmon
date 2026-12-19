<?php

namespace App\Services;

use App\Notifications\CsirtIncidentNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

class HostingerExpiryService
{
    private const BASE_URL = 'https://developers.hostinger.com/api';

    /**
     * @param  array<int, string>  $tokens
     */
    public function __construct(
        private readonly array $tokens,
        private readonly int $timeout = 15,
    ) {}

    public static function fromConfig(): self
    {
        $tokens = config('services.hostinger.tokens', []);

        return new self(
            tokens: is_array($tokens) ? array_values(array_filter(array_map('trim', $tokens))) : [],
            timeout: (int) config('services.hostinger.timeout', 15),
        );
    }

    public function isConfigured(): bool
    {
        return $this->tokens !== [];
    }

    /**
     * Mengambil daftar langganan hosting dari satu atau beberapa token Hostinger.
     * Deduplikasi per subscription_id mencegah data ganda jika dua token merujuk ke akun yang sama.
     *
     * @return array<int, array{
     *     subscription_id: string,
     *     domain: string,
     *     name: string,
     *     status: string,
     *     order_status: ?string,
     *     expires_at: ?Carbon,
     *     is_auto_renewed: bool,
     *     days_remaining: ?int,
     *     renewal_price: ?int
     * }>
     */
    public function fetchAllSubscriptions(): array
    {
        $timezone = 'Asia/Makassar';
        $today = now($timezone)->startOfDay();
        $bySubscription = [];

        foreach ($this->tokens as $token) {
            $subscriptions = $this->get($token, '/billing/v1/subscriptions');
            $ordersPayload = $this->get($token, '/hosting/v1/orders', ['page' => 1, 'per_page' => 100]);
            $websitesPayload = $this->get($token, '/hosting/v1/websites', ['page' => 1, 'per_page' => 100]);

            $ordersBySubscription = [];
            foreach ($ordersPayload['data'] ?? [] as $order) {
                if (isset($order['subscription_id'])) {
                    $ordersBySubscription[$order['subscription_id']] = $order;
                }
            }

            $domainsByOrder = [];
            foreach ($websitesPayload['data'] ?? [] as $website) {
                $orderId = $website['order_id'] ?? null;
                $domain = $website['domain'] ?? null;
                if (! $orderId || ! $domain) {
                    continue;
                }

                if (($website['vhost_type'] ?? null) === 'main' || ! isset($domainsByOrder[$orderId])) {
                    $domainsByOrder[$orderId] = $domain;
                }
            }

            foreach ($subscriptions as $subscription) {
                $subscriptionId = (string) ($subscription['id'] ?? '');
                if ($subscriptionId === '' || isset($bySubscription[$subscriptionId])) {
                    continue;
                }

                $order = $ordersBySubscription[$subscriptionId] ?? null;
                $orderId = $order['id'] ?? null;
                $domain = ($orderId && isset($domainsByOrder[$orderId]))
                    ? (string) $domainsByOrder[$orderId]
                    : "Subscription {$subscriptionId}";

                $expiresRaw = $subscription['expires_at'] ?? $subscription['next_billing_at'] ?? null;
                $expiresAt = $expiresRaw ? Carbon::parse($expiresRaw)->setTimezone($timezone) : null;
                $daysRemaining = $expiresAt
                    ? (int) $today->diffInDays($expiresAt->copy()->startOfDay(), false)
                    : null;

                $bySubscription[$subscriptionId] = [
                    'subscription_id' => $subscriptionId,
                    'domain' => $domain,
                    'name' => (string) ($subscription['name'] ?? 'Hosting'),
                    'status' => (string) ($subscription['status'] ?? 'unknown'),
                    'order_status' => isset($order['status']) ? (string) $order['status'] : null,
                    'expires_at' => $expiresAt,
                    'is_auto_renewed' => (bool) ($subscription['is_auto_renewed'] ?? false),
                    'days_remaining' => $daysRemaining,
                    'renewal_price' => isset($subscription['renewal_price']) ? (int) $subscription['renewal_price'] : null,
                ];
            }
        }

        $results = array_values($bySubscription);
        usort($results, function (array $a, array $b): int {
            $daysA = $a['days_remaining'] ?? PHP_INT_MAX;
            $daysB = $b['days_remaining'] ?? PHP_INT_MAX;

            return $daysA <=> $daysB;
        });

        return $results;
    }

    /**
     * Memilih langganan yang melewati ambang pengingat kedaluwarsa atau berstatus tidak aktif.
     *
     * @param  array<int, array<string, mixed>>  $subscriptions
     * @param  array<int, int>  $warningDays
     * @return array<int, array{subscription: array<string, mixed>, bucket: string, severity: string, reason: string}>
     */
    public function evaluateAlerts(array $subscriptions, array $warningDays): array
    {
        $sortedThresholds = array_values(array_unique(array_filter($warningDays, fn (int $day): bool => $day > 0)));
        sort($sortedThresholds);

        $alerts = [];

        foreach ($subscriptions as $subscription) {
            $orderStatus = $subscription['order_status'] ?? null;
            if ($orderStatus !== null && $orderStatus !== 'active') {
                $alerts[] = [
                    'subscription' => $subscription,
                    'bucket' => "status_{$orderStatus}",
                    'severity' => 'critical',
                    'reason' => "Status hosting: {$orderStatus}",
                ];
            }

            $daysRemaining = $subscription['days_remaining'] ?? null;
            if ($daysRemaining === null) {
                continue;
            }

            if ($daysRemaining <= 0) {
                $alerts[] = [
                    'subscription' => $subscription,
                    'bucket' => 'expired',
                    'severity' => 'critical',
                    'reason' => $daysRemaining === 0
                        ? 'Berakhir hari ini'
                        : 'Sudah kedaluwarsa '.abs($daysRemaining).' hari lalu',
                ];

                continue;
            }

            // Ambil ambang terkecil yang >= sisa hari agar cron yang sempat terlewat tetap mengirim 1 pengingat.
            $matchedThreshold = null;
            foreach ($sortedThresholds as $threshold) {
                if ($daysRemaining <= $threshold) {
                    $matchedThreshold = $threshold;
                    break;
                }
            }

            if ($matchedThreshold !== null) {
                $alerts[] = [
                    'subscription' => $subscription,
                    'bucket' => "h{$matchedThreshold}",
                    'severity' => $matchedThreshold <= 7 ? 'critical' : 'warning',
                    'reason' => "Akan berakhir dalam {$daysRemaining} hari",
                ];
            }
        }

        return $alerts;
    }

    /**
     * Menjalankan evaluasi peringatan dan mengirim notifikasi Telegram tanpa duplikasi.
     *
     * @param  array<int, array<string, mixed>>  $subscriptions
     * @param  array<int, int>  $warningDays
     */
    public function dispatchAlerts(array $subscriptions, array $warningDays): int
    {
        $alerts = $this->evaluateAlerts($subscriptions, $warningDays);
        $todayKey = now('Asia/Makassar')->toDateString();
        $pending = [];

        foreach ($alerts as $alert) {
            $sub = $alert['subscription'];
            $bucket = $alert['bucket'];
            $expiresKey = $sub['expires_at'] instanceof Carbon
                ? $sub['expires_at']->toDateString()
                : 'none';

            $isDailyRepeat = $bucket === 'expired' || str_starts_with($bucket, 'status_');
            $cacheKey = $isDailyRepeat
                ? "hostinger_alert:{$sub['subscription_id']}:{$bucket}:{$todayKey}"
                : "hostinger_alert:{$sub['subscription_id']}:{$expiresKey}:{$bucket}";

            if (Cache::has($cacheKey)) {
                continue;
            }

            $pending[] = [
                'alert' => $alert,
                'cache_key' => $cacheKey,
                'ttl' => $isDailyRepeat ? now()->addDay() : now()->addDays(180),
            ];
        }

        if ($pending === []) {
            return 0;
        }

        $hasCritical = false;
        $lines = [];

        foreach ($pending as $item) {
            $alert = $item['alert'];
            $sub = $alert['subscription'];

            if ($alert['severity'] === 'critical') {
                $hasCritical = true;
            }

            $expiresLabel = $sub['expires_at'] instanceof Carbon
                ? $sub['expires_at']->locale('id')->translatedFormat('d F Y')
                : '-';
            $autoRenewLabel = $sub['is_auto_renewed'] ? 'Aktif' : 'Nonaktif';

            $lines[] = "- {$sub['domain']}\n"
                ."  {$alert['reason']}\n"
                ."  Berakhir: {$expiresLabel} (Auto-renew: {$autoRenewLabel})";
        }

        $this->notifyTelegram(
            title: 'PERINGATAN MASA AKTIF HOSTING',
            message: implode("\n\n", $lines),
            severity: $hasCritical ? 'critical' : 'warning'
        );

        foreach ($pending as $item) {
            Cache::put($item['cache_key'], true, $item['ttl']);
        }

        return count($pending);
    }

    /**
     * @param  array<int, array<string, mixed>>  $subscriptions
     */
    public function dispatchSummary(array $subscriptions): void
    {
        $lines = [];
        foreach ($subscriptions as $sub) {
            $expiresLabel = $sub['expires_at'] instanceof Carbon
                ? $sub['expires_at']->locale('id')->translatedFormat('d F Y')
                : '-';
            $daysLabel = $sub['days_remaining'] !== null ? "{$sub['days_remaining']} hari" : '-';
            $status = $sub['order_status'] ?? $sub['status'];
            $lines[] = "- {$sub['domain']}: {$expiresLabel} ({$daysLabel}, {$status})";
        }

        $message = $lines === []
            ? 'Tidak ada langganan hosting ditemukan.'
            : implode("\n", $lines);

        $this->notifyTelegram(
            title: 'RINGKASAN MASA AKTIF HOSTING',
            message: $message,
            severity: 'info'
        );
    }

    private function notifyTelegram(string $title, string $message, string $severity): void
    {
        $chatId = (string) config('services.telegram-bot-api.chat_id', '');
        if ($chatId === '' || empty(config('services.telegram-bot-api.token'))) {
            return;
        }

        Notification::route('telegram', $chatId)
            ->notify(new CsirtIncidentNotification($title, $message, $severity));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<mixed>
     */
    private function get(string $token, string $path, array $query = []): array
    {
        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout($this->timeout)
            ->connectTimeout(5)
            ->get(self::BASE_URL.$path, $query);

        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengambil data Hostinger ({$path}): HTTP {$response->status()}");
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }
}
