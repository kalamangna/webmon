<?php

namespace App\Services;

use App\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SinjaiEmailsSyncService
{
    /**
     * Menarik daftar domain website resmi dari API Gateway sinjai-emails ke webmon.
     *
     * @return array{status: string, created?: int, updated?: int, skipped?: int, error?: string}
     */
    public function sync(): array
    {
        $baseUrl = rtrim((string) config('services.sinjai_emails.url'), '/');
        $token = (string) config('services.sinjai_emails.token');

        if ($baseUrl === '' || $token === '') {
            return [
                'status' => 'skipped',
                'error' => 'Konfigurasi SINJAI_EMAILS_API_URL atau SINJAI_EMAILS_API_TOKEN belum diisi.',
            ];
        }

        try {
            $response = Http::timeout(15)
                ->connectTimeout(5)
                ->withToken($token)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => 'WebMonSinjai/1.0 (+https://webmon.sinjaikab.go.id)',
                ])
                ->get("{$baseUrl}/api/v1/websites");

            if (! $response->successful()) {
                throw new \RuntimeException("Sinjai Emails API returned {$response->status()}");
            }

            $rows = $response->json('data');
            if (! is_array($rows)) {
                throw new \RuntimeException('Payload data dari Sinjai Emails API tidak valid.');
            }

            $created = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    $skipped++;

                    continue;
                }

                $domain = strtolower(trim((string) preg_replace('#^https?://#i', '', (string) ($row['domain'] ?? '')), "/ \t\r\n"));
                $name = trim((string) ($row['name'] ?? ''));

                if ($domain === '' || $name === '') {
                    $skipped++;

                    continue;
                }

                $category = in_array($row['category'] ?? '', ['opd', 'kecamatan', 'kelurahan', 'desa'], true)
                    ? $row['category']
                    : 'opd';

                $platform = filled($row['platform'] ?? null) ? trim((string) $row['platform']) : null;
                $keterangan = (string) ($row['keterangan'] ?? '');
                $isUnregistered = str_contains(strtolower($keterangan), 'belum registrasi');
                $isWafProtected = $platform === 'SIDEKA-NG';

                $existing = Website::where('domain', $domain)->first();

                if ($existing) {
                    $attributes = [
                        'parent_region' => $existing->parent_region ?: ($row['parent_region'] ?? null),
                    ];

                    $isRegional = in_array($category, ['desa', 'kelurahan', 'kecamatan'], true);

                    if ($platform !== null && (blank($existing->platform) || $isRegional)) {
                        $attributes['platform'] = $platform;
                    }

                    // Untuk wilayah, status WAF selalu mengikuti platform terkini agar migrasi
                    // keluar dari SIDEKA-NG langsung menonaktifkan flag WAF.
                    $attributes['is_waf_protected'] = ($platform !== null && $isRegional)
                        ? $isWafProtected
                        : ($existing->is_waf_protected || $isWafProtected);

                    if ($isUnregistered && $existing->current_status !== 'unregistered') {
                        $attributes['is_active'] = false;
                        $attributes['current_status'] = 'unregistered';
                    } elseif (! $isUnregistered && $existing->current_status === 'unregistered') {
                        $attributes['is_active'] = true;
                        $attributes['current_status'] = 'unknown';
                    }

                    $existing->update($attributes);
                    $updated++;

                    continue;
                }

                $baseSlug = Str::slug($domain);
                $slug = $baseSlug;
                $suffix = 1;
                while (Website::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$suffix}";
                    $suffix++;
                }

                Website::create([
                    'name' => $name,
                    'slug' => $slug,
                    'category' => $category,
                    'parent_region' => $row['parent_region'] ?? null,
                    'platform' => $platform,
                    'domain' => $domain,
                    'url' => "https://{$domain}",
                    'current_status' => $isUnregistered ? 'unregistered' : 'unknown',
                    'is_active' => ! $isUnregistered,
                    'is_waf_protected' => $isWafProtected,
                ]);
                $created++;
            }

            return [
                'status' => 'success',
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }
}
