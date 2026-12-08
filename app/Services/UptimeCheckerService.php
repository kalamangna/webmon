<?php

namespace App\Services;

use App\Models\IncidentAlert;
use App\Models\UptimeLog;
use App\Models\Website;
use App\Notifications\CsirtIncidentNotification;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Throwable;

class UptimeCheckerService
{
    private const CONSECUTIVE_FAILURE_THRESHOLD = 3;

    private const USER_AGENT = 'WebMonSinjai/1.0 (+https://webmon.sinjaikab.go.id)';

    /**
     * Memeriksa banyak website sekaligus secara paralel menggunakan Http::pool().
     *
     * @param  Collection<int, Website>  $websites
     * @return array<int, array<string, mixed>>
     */
    public function checkBatch(Collection $websites, bool $forceSsl = false): array
    {
        $results = [];

        foreach ($websites->chunk(10) as $chunk) {
            $chunk = $chunk->values();
            $batchStart = microtime(true);

            $responses = Http::pool(function (Pool $pool) use ($chunk) {
                foreach ($chunk as $index => $website) {
                    $this->configureHttpClient($pool->as((string) $index))
                        ->get($website->url);
                }
            });

            $elapsedMs = round((microtime(true) - $batchStart) * 1000, 2);

            foreach ($chunk as $index => $website) {
                $response = $responses[(string) $index] ?? null;
                $parsed = $this->parsePoolResponse($response, $elapsedMs);

                $results[] = $this->recordCheckResult(
                    website: $website,
                    isOnline: $parsed['is_online'],
                    httpCode: $parsed['http_code'],
                    responseTimeMs: $parsed['response_time_ms'],
                    errorMessage: $parsed['error_message'],
                    forceSsl: $forceSsl
                );
            }
        }

        return $results;
    }

    /**
     * Memeriksa ketersediaan HTTP dan masa berlaku sertifikat SSL suatu website instansi/wilayah.
     */
    public function check(Website $website, bool $forceSsl = true): array
    {
        $startTime = microtime(true);
        $isOnline = false;
        $httpCode = null;
        $errorMessage = null;

        try {
            $response = $this->configureHttpClient(Http::timeout(15))
                ->get($website->url);

            $responseTimeMs = round((microtime(true) - $startTime) * 1000, 2);
            $httpCode = $response->status();
            $isOnline = ($httpCode >= 200 && $httpCode < 400);

            if (! $isOnline) {
                $errorMessage = "HTTP status returned {$httpCode}";
            }
        } catch (Throwable $e) {
            $responseTimeMs = round((microtime(true) - $startTime) * 1000, 2);
            $isOnline = false;
            $errorMessage = $e->getMessage();
        }

        return $this->recordCheckResult(
            website: $website,
            isOnline: $isOnline,
            httpCode: $httpCode,
            responseTimeMs: $responseTimeMs,
            errorMessage: $errorMessage,
            forceSsl: $forceSsl
        );
    }

    /**
     * Mengurai hasil respons dari Http::pool().
     */
    protected function parsePoolResponse(mixed $response, float $fallbackElapsedMs): array
    {
        if ($response instanceof Response) {
            $httpCode = $response->status();
            $isOnline = ($httpCode >= 200 && $httpCode < 400);
            $transferTime = $response->handlerStats()['total_time'] ?? null;
            $responseTimeMs = $transferTime !== null ? round(((float) $transferTime) * 1000, 2) : $fallbackElapsedMs;

            return [
                'is_online' => $isOnline,
                'http_code' => $httpCode,
                'response_time_ms' => $responseTimeMs,
                'error_message' => $isOnline ? null : "HTTP status returned {$httpCode}",
            ];
        }

        $errorMessage = $response instanceof Throwable ? $response->getMessage() : 'Koneksi gagal atau timeout.';

        return [
            'is_online' => false,
            'http_code' => null,
            'response_time_ms' => $fallbackElapsedMs,
            'error_message' => $errorMessage,
        ];
    }

    /**
     * Mencatat log hasil cek, memperbarui status website, dan memicu alert bila perlu.
     */
    protected function recordCheckResult(
        Website $website,
        bool $isOnline,
        ?int $httpCode,
        float $responseTimeMs,
        ?string $errorMessage,
        bool $forceSsl
    ): array {
        $shouldCheckSsl = $forceSsl
            || $website->ssl_days_left === null
            || $website->ssl_checked_at === null
            || $website->ssl_checked_at->lte(now()->subDay());

        $sslInfo = $shouldCheckSsl
            ? $this->inspectSslCertificate($website->domain ?: (string) parse_url($website->url, PHP_URL_HOST))
            : [
                'issuer' => $website->ssl_issuer,
                'expires_at' => $website->ssl_expires_at,
                'days_left' => $website->ssl_days_left,
            ];

        $isWafResponse = $website->is_waf_protected && $httpCode === 503;
        if ($isWafResponse) {
            $isOnline = true;
            $errorMessage = null;
        }

        $previousStatus = $website->current_status;
        $consecutiveFailures = $isOnline ? 0 : ((int) $website->consecutive_failures + 1);

        if (! $isOnline) {
            // Hindari false-positive dari gangguan sesaat: butuh 3x gagal beruntun untuk status offline
            $currentStatus = ($consecutiveFailures >= self::CONSECUTIVE_FAILURE_THRESHOLD || $previousStatus === 'offline')
                ? 'offline'
                : 'degraded';
        } elseif ($isWafResponse) {
            $currentStatus = 'waf_protected';
        } elseif ($responseTimeMs > 4000 || ($sslInfo['days_left'] !== null && $sslInfo['days_left'] <= 7)) {
            $currentStatus = 'degraded';
        } else {
            $currentStatus = 'online';
        }

        UptimeLog::create([
            'website_id' => $website->id,
            'is_online' => $isOnline,
            'http_status' => $httpCode,
            'response_time_ms' => $responseTimeMs,
            'error_message' => $errorMessage,
            'checked_at' => now(),
        ]);

        $website->update([
            'current_status' => $currentStatus,
            'consecutive_failures' => $consecutiveFailures,
            'last_http_code' => $httpCode,
            'last_response_time_ms' => $responseTimeMs,
            'last_checked_at' => now(),
            'ssl_issuer' => $sslInfo['issuer'],
            'ssl_expires_at' => $sslInfo['expires_at'],
            'ssl_days_left' => $sslInfo['days_left'],
            'ssl_checked_at' => $shouldCheckSsl ? now() : $website->ssl_checked_at,
            'last_error_message' => $errorMessage,
        ]);

        if ($currentStatus === 'offline' && $previousStatus !== 'offline') {
            $httpLabel = $httpCode !== null ? (string) $httpCode : 'Timeout';
            $shortError = mb_strimwidth((string) ($errorMessage ?: 'Tidak ada respons'), 0, 80, '...');
            $msg = "{$website->domain} • HTTP {$httpLabel} • {$shortError}";

            IncidentAlert::create([
                'website_id' => $website->id,
                'alert_type' => 'down',
                'severity' => 'critical',
                'message' => $msg,
                'notified_at' => now(),
            ]);

            $this->sendTelegramNotification(
                title: "Gangguan: {$website->name}",
                message: $msg,
                severity: 'critical',
                url: $website->url
            );
        } elseif ($isOnline && $previousStatus === 'offline') {
            IncidentAlert::where('website_id', $website->id)
                ->where('alert_type', 'down')
                ->where('is_resolved', false)
                ->update([
                    'is_resolved' => true,
                    'resolved_at' => now(),
                ]);

            $latencyMs = round($responseTimeMs);

            $this->sendTelegramNotification(
                title: "Normal: {$website->name}",
                message: "{$website->domain} • {$latencyMs} ms",
                severity: 'success',
                url: $website->url
            );
        }

        if ($shouldCheckSsl && $sslInfo['days_left'] !== null) {
            if ($sslInfo['days_left'] <= 14) {
                $existingAlert = IncidentAlert::where('website_id', $website->id)
                    ->where('alert_type', 'ssl_expiring')
                    ->where('is_resolved', false)
                    ->first();

                if (! $existingAlert) {
                    $sslMsg = "{$website->domain} • sisa {$sslInfo['days_left']} hari";

                    IncidentAlert::create([
                        'website_id' => $website->id,
                        'alert_type' => 'ssl_expiring',
                        'severity' => $sslInfo['days_left'] <= 3 ? 'critical' : 'warning',
                        'message' => $sslMsg,
                        'notified_at' => now(),
                    ]);

                    $this->sendTelegramNotification(
                        title: "SSL Hampir Habis: {$website->name}",
                        message: $sslMsg,
                        severity: $sslInfo['days_left'] <= 3 ? 'critical' : 'warning',
                        url: $website->url
                    );
                }
            } else {
                IncidentAlert::where('website_id', $website->id)
                    ->where('alert_type', 'ssl_expiring')
                    ->where('is_resolved', false)
                    ->update([
                        'is_resolved' => true,
                        'resolved_at' => now(),
                    ]);
            }
        }

        return [
            'website' => $website->name,
            'status' => $currentStatus,
            'http_code' => $httpCode,
            'response_time_ms' => $responseTimeMs,
            'ssl' => $sslInfo,
        ];
    }

    /**
     * Mengirim notifikasi Telegram tanpa mengganggu alur pengecekan bila gagal.
     */
    protected function sendTelegramNotification(string $title, string $message, string $severity, ?string $url): void
    {
        try {
            Notification::route('telegram', config('services.telegram-bot-api.chat_id'))
                ->notify(new CsirtIncidentNotification(
                    title: $title,
                    message: $message,
                    severity: $severity,
                    url: $url
                ));
        } catch (Throwable) {
            // Abaikan error koneksi telegram
        }
    }

    /**
     * Memeriksa informasi sertifikat SSL domain target.
     */
    protected function inspectSslCertificate(string $host): array
    {
        $result = [
            'issuer' => null,
            'expires_at' => null,
            'days_left' => null,
        ];

        try {
            $context = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'SNI_enabled' => true,
                    'peer_name' => $host,
                ],
            ]);

            $resolvedIpv4 = gethostbyname($host);
            $targetHost = filter_var($resolvedIpv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? $resolvedIpv4 : $host;

            $client = @stream_socket_client(
                "ssl://{$targetHost}:443",
                $errno,
                $errstr,
                5,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if ($client) {
                $params = stream_context_get_params($client);
                $cert = $params['options']['ssl']['peer_certificate'] ?? null;

                if ($cert) {
                    $certInfo = openssl_x509_parse($cert);
                    if ($certInfo && isset($certInfo['validTo_time_t'])) {
                        $expiresAt = Carbon::createFromTimestamp($certInfo['validTo_time_t']);
                        $daysLeft = (int) now()->diffInDays($expiresAt, false);
                        $issuer = $certInfo['issuer']['O'] ?? $certInfo['issuer']['CN'] ?? 'Unknown Issuer';

                        $result['issuer'] = (string) $issuer;
                        $result['expires_at'] = $expiresAt;
                        $result['days_left'] = $daysLeft;
                    }
                }
                fclose($client);
            }
        } catch (Throwable) {
            // Abaikan jika handshake gagal
        }

        return $result;
    }

    /**
     * Menyeragamkan opsi klien HTTP dan memaksa resolusi IPv4 agar host dual-stack seperti Blogger tidak timeout di IPv6.
     */
    protected function configureHttpClient(PendingRequest $request): PendingRequest
    {
        return $request
            ->timeout(15)
            ->connectTimeout(10)
            ->withoutRedirecting()
            ->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]])
            ->withHeaders(['User-Agent' => self::USER_AGENT]);
    }
}
