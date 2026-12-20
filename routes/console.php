<?php

use App\Models\TelemetrySnapshot;
use App\Models\UptimeLog;
use App\Models\Website;
use App\Services\HostingerExpiryService;
use App\Services\SinjaiEmailsSyncService;
use App\Services\TelemetrySyncService;
use App\Services\UptimeCheckerService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pantau:check-uptime', function (UptimeCheckerService $checker) {
    $this->info('Memulai pengecekan uptime paralel seluruh website OPD, Kecamatan, Kelurahan & Desa...');
    $websites = Website::where('is_active', true)->get();

    $results = $checker->checkBatch($websites);

    foreach ($results as $result) {
        $this->line("- {$result['website']}: {$result['status']} ({$result['response_time_ms']}ms, HTTP {$result['http_code']})");
    }

    $this->info('Pemeriksaan uptime selesai!');
})->purpose('Cek ketersediaan HTTP dan SSL seluruh domain instansi & wilayah');

Artisan::command('pantau:sync-telemetry', function (TelemetrySyncService $syncer) {
    $this->info('Memulai sinkronisasi telemetri dan artikel...');
    $websites = Website::query()
        ->where('is_active', true)
        ->where('current_status', '!=', 'offline')
        ->where(function ($query) {
            $query->whereIn('platform', ['WordPress', 'Blogger', 'CMS Desa', 'CMS Kelurahan', 'CMS Kecamatan', 'CMS OPD'])
                ->orWhereNotNull('api_key');
        })
        ->get();

    foreach ($websites as $website) {
        $result = $syncer->sync($website);
        $status = $result['status'] ?? 'unknown';
        $this->line("- [{$website->category}] {$result['website']}: {$status}");
    }

    // Dead man's switch: tetap pantau umur backup terakhir meski situs sedang offline/suspend.
    $offlineWebsites = Website::query()
        ->where('is_active', true)
        ->where('current_status', 'offline')
        ->whereNotNull('latest_backup_at')
        ->get();

    foreach ($offlineWebsites as $website) {
        if ($syncer->checkStaleBackupForOfflineWebsite($website)) {
            $this->line("- [{$website->category}] {$website->name}: backup_overdue (offline)");
        }
    }

    $this->info('Sinkronisasi telemetri selesai!');
})->purpose('Sinkronisasi data backup, versi CMS, konten, dan status internal instansi/wilayah');

Artisan::command('pantau:prune-logs', function () {
    $cutoff = now()->subDays(30);
    $uptimeDeleted = UptimeLog::where('checked_at', '<', $cutoff)->delete();
    $telemetryDeleted = TelemetrySnapshot::where('recorded_at', '<', $cutoff)->delete();

    $this->info("Pemangkasan log selesai: {$uptimeDeleted} uptime log dan {$telemetryDeleted} snapshot telemetri dihapus.");
})->purpose('Hapus log uptime dan snapshot telemetri yang lebih lama dari 30 hari');

Artisan::command('pantau:sync-domains', function (SinjaiEmailsSyncService $syncer) {
    $this->info('Menarik daftar domain dari Sinjai Emails...');
    $result = $syncer->sync();

    if (($result['status'] ?? '') !== 'success') {
        $this->warn($result['error'] ?? 'Sinkronisasi domain gagal.');

        return;
    }

    $this->info("Sinkronisasi domain selesai: {$result['created']} baru, {$result['updated']} diperbarui, {$result['skipped']} dilewati.");
})->purpose('Sinkronisasi daftar website OPD, Kecamatan, Kelurahan, dan Desa dari API Sinjai Emails');

Artisan::command('pantau:check-hostinger {--all : Tampilkan tabel seluruh langganan hosting} {--notify-test : Kirim ringkasan status hosting ke Telegram}', function () {
    $service = HostingerExpiryService::fromConfig();

    if (! $service->isConfigured()) {
        $this->info('HOSTINGER_API_TOKENS belum dikonfigurasi; pengecekan dilewati.');

        return 0;
    }

    try {
        $subscriptions = $service->fetchAllSubscriptions();
    } catch (Throwable $e) {
        $this->error($e->getMessage());

        if (! $this->option('notify-test')) {
            $service->notifyApiFailure($e);
        }

        return 1;
    }

    if ($this->option('all') || $this->option('notify-test')) {
        $rows = array_map(function (array $sub): array {
            $expiresLabel = $sub['expires_at'] instanceof Carbon
                ? $sub['expires_at']->locale('id')->translatedFormat('d F Y')
                : '-';

            return [
                $sub['domain'],
                $sub['name'],
                $sub['order_status'] ?? $sub['status'],
                $expiresLabel,
                $sub['days_remaining'] !== null ? $sub['days_remaining'].' hari' : '-',
                $sub['is_auto_renewed'] ? 'Ya' : 'Tidak',
            ];
        }, $subscriptions);

        $this->table(['Domain', 'Paket', 'Status', 'Berakhir', 'Sisa', 'Auto-Renew'], $rows);
    }

    if ($this->option('notify-test')) {
        if (! $service->dispatchSummary($subscriptions)) {
            $this->warn('Ringkasan status hosting gagal dikirim ke Telegram. Periksa konfigurasi token/chat ID atau log.');

            return 1;
        }

        $this->info('Ringkasan status hosting dikirim ke Telegram.');

        return 0;
    }

    $warningDays = (array) config('services.hostinger.warning_days', [90, 30, 14, 7, 3, 1]);
    $sentCount = $service->dispatchAlerts($subscriptions, $warningDays);

    $this->info($sentCount > 0
        ? "{$sentCount} peringatan hosting dikirim ke Telegram."
        : 'Tidak ada peringatan hosting baru untuk dikirim.');

    return 0;
})->purpose('Cek masa berlaku hosting Hostinger dan kirim peringatan kedaluwarsa ke Telegram');

// Penjadwalan berkala
Schedule::command('pantau:check-uptime')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('pantau:sync-telemetry')->everyTwoHours()->withoutOverlapping();
Schedule::command('pantau:sync-domains')->dailyAt('04:00')->withoutOverlapping();
Schedule::command('pantau:check-hostinger')
    ->dailyAt('08:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();
Schedule::command('pantau:prune-logs')->dailyAt('03:00');
