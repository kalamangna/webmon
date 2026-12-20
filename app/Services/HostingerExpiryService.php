<?php

namespace App\Services;

use App\Models\Website;
use App\Notifications\CsirtIncidentNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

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
     * @return array<int, array{subscription: array<string, mixed>, bucket: string, severity: string, reason: string, title_prefix: string}>
     */
    public function evaluateAlerts(array $subscriptions, array $warningDays): array
    {
        $sortedThresholds = array_values(array_unique(array_filter($warningDays, fn (int $day): bool => $day > 0)));
        sort($sortedThresholds);

        $alerts = [];

        foreach ($subscriptions as $subscription) {
            $orderStatus = $subscription['order_status'] ?? null;
            if ($orderStatus !== null && $orderStatus !== 'active') {
                $statusLabel = $this->formatStatus($orderStatus);
                $alerts[] = [
                    'subscription' => $subscription,
                    'bucket' => "status_{$orderStatus}",
                    'severity' => 'critical',
                    'reason' => $statusLabel,
                    'title_prefix' => 'Hosting '.ucwords($statusLabel),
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
                        ? 'berakhir hari ini'
                        : 'kedaluwarsa '.$this->formatNumber(abs($daysRemaining)).' hari lalu',
                    'title_prefix' => 'Hosting Kedaluwarsa',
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
                    'reason' => 'sisa '.$this->formatNumber($daysRemaining).' hari',
                    'title_prefix' => 'Hosting Hampir Habis',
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
        $totalPending = count($pending);
        $domains = array_values(array_unique(array_map(
            fn (array $item): string => (string) $item['alert']['subscription']['domain'],
            $pending
        )));
        $backupSummaries = $this->loadBackupSummaries($domains);
        $lines = [];

        foreach ($pending as $item) {
            $alert = $item['alert'];
            $sub = $alert['subscription'];

            if ($alert['severity'] === 'critical') {
                $hasCritical = true;
            }

            $metaParts = [$sub['domain'], $alert['reason']];

            if ($sub['expires_at'] instanceof Carbon) {
                $metaParts[] = 'berakhir '.$sub['expires_at']->locale('id')->translatedFormat('d M Y');
            }

            if (isset($backupSummaries[$sub['domain']])) {
                array_push($metaParts, ...$backupSummaries[$sub['domain']]);
            }

            if ($sub['is_auto_renewed']) {
                $metaParts[] = 'auto-renew';
            }

            $lines[] = implode(' • ', $metaParts);
        }

        if ($totalPending === 1) {
            $singleAlert = $pending[0]['alert'];
            $title = "{$singleAlert['title_prefix']}: {$singleAlert['subscription']['domain']}";
        } else {
            $title = "Hosting: {$totalPending} Perlu Perhatian";
        }

        $sent = $this->notifyTelegram(
            title: $title,
            message: implode("\n", $lines),
            severity: $hasCritical ? 'critical' : 'warning'
        );

        if (! $sent) {
            return 0;
        }

        foreach ($pending as $item) {
            Cache::put($item['cache_key'], true, $item['ttl']);
        }

        return $totalPending;
    }

    /**
     * @param  array<int, array<string, mixed>>  $subscriptions
     */
    public function dispatchSummary(array $subscriptions): bool
    {
        if ($subscriptions === []) {
            return $this->notifyTelegram(
                title: 'Ringkasan Hosting',
                message: 'Tidak ada langganan hosting ditemukan',
                severity: 'info'
            );
        }

        $lines = [];
        foreach ($subscriptions as $sub) {
            $expiresLabel = $sub['expires_at'] instanceof Carbon
                ? $sub['expires_at']->locale('id')->translatedFormat('d M Y')
                : '-';
            $daysLabel = $sub['days_remaining'] !== null
                ? $this->formatNumber((int) $sub['days_remaining']).' hari'
                : '-';
            $statusLabel = $this->formatStatus($sub['order_status'] ?? $sub['status']);

            $lines[] = "{$sub['domain']} • {$expiresLabel} • {$daysLabel} • {$statusLabel}";
        }

        $total = count($subscriptions);

        return $this->notifyTelegram(
            title: "Ringkasan Hosting: {$total} Domain",
            message: implode("\n", $lines),
            severity: 'info'
        );
    }

    /**
     * Mengirim peringatan Telegram maksimal 1x per hari saat API Hostinger gagal atau token kedaluwarsa.
     */
    public function notifyApiFailure(Throwable $exception): bool
    {
        $rawMessage = $exception->getMessage();
        $httpStatus = null;
        if (preg_match('/HTTP\s+(\d{3})/', $rawMessage, $matches) === 1) {
            $httpStatus = (int) $matches[1];
        }

        $isAuthError = in_array($httpStatus, [401, 403], true);
        $errorType = $isAuthError ? 'auth' : 'api';
        $todayKey = now('Asia/Makassar')->toDateString();
        $cacheKey = "hostinger_alert:api_error:{$errorType}:{$todayKey}";

        if (Cache::has($cacheKey)) {
            return false;
        }

        if ($isAuthError) {
            $title = 'Token API Hostinger Kedaluwarsa';
            $message = "hostinger • HTTP {$httpStatus} • perbarui HOSTINGER_API_TOKENS dan jalankan config:cache";
            $severity = 'critical';
        } else {
            $shortError = mb_strimwidth($rawMessage, 0, 120, '...');
            $title = 'Gagal Cek Hosting Hostinger';
            $message = "hostinger • {$shortError}";
            $severity = 'warning';
        }

        $sent = $this->notifyTelegram(
            title: $title,
            message: $message,
            severity: $severity
        );

        if (! $sent) {
            return false;
        }

        Cache::put($cacheKey, true, now()->addDay());

        return true;
    }

    private function formatStatus(?string $status): string
    {
        if ($status === null || $status === '') {
            return 'tidak diketahui';
        }

        return match (strtolower($status)) {
            'active' => 'aktif',
            'suspended' => 'ditangguhkan',
            'pending' => 'menunggu',
            'cancelled', 'canceled' => 'dibatalkan',
            'expired' => 'kedaluwarsa',
            'non_renewing' => 'tidak diperpanjang',
            default => strtolower(str_replace('_', ' ', $status)),
        };
    }

    /**
     * Memuat ringkasan backup terakhir dan status Google Drive dari tabel websites.
     *
     * @param  array<int, string>  $domains
     * @return array<string, array<int, string>>
     */
    private function loadBackupSummaries(array $domains): array
    {
        if ($domains === [] || ! Schema::hasTable('websites')) {
            return [];
        }

        $websites = Website::query()
            ->whereIn('domain', $domains)
            ->get(['domain', 'latest_backup_at', 'backup_storage_status']);

        $summaries = [];

        foreach ($websites as $website) {
            $parts = [];

            if ($website->latest_backup_at !== null) {
                $parts[] = 'backup '.$website->latest_backup_at
                    ->copy()
                    ->setTimezone('Asia/Makassar')
                    ->locale('id')
                    ->translatedFormat('d M Y');
            } else {
                $parts[] = 'belum ada backup';
            }

            $googleStorage = data_get($website->backup_storage_status, 'google');
            if (is_array($googleStorage)) {
                $parts[] = ! empty($googleStorage['reachable']) ? 'gdrive aktif' : 'gdrive bermasalah';
            } else {
                $parts[] = 'tanpa gdrive';
            }

            $summaries[$website->domain] = $parts;
        }

        return $summaries;
    }

    private function formatNumber(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    private function notifyTelegram(string $title, string $message, string $severity): bool
    {
        $chatId = (string) config('services.telegram-bot-api.chat_id', '');
        if ($chatId === '' || empty(config('services.telegram-bot-api.token'))) {
            Log::warning('Notifikasi Telegram hosting dilewati karena token atau chat ID belum dikonfigurasi.');

            return false;
        }

        try {
            Notification::route('telegram', $chatId)
                ->notify(new CsirtIncidentNotification($title, $message, $severity));

            return true;
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Telegram hosting.', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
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
