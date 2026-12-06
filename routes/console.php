<?php

use App\Models\TelemetrySnapshot;
use App\Models\UptimeLog;
use App\Models\Website;
use App\Services\SinjaiEmailsSyncService;
use App\Services\TelemetrySyncService;
use App\Services\UptimeCheckerService;
use Illuminate\Foundation\Inspiring;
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

// Penjadwalan berkala
Schedule::command('pantau:check-uptime')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('pantau:sync-telemetry')->everyTwoHours()->withoutOverlapping();
Schedule::command('pantau:sync-domains')->dailyAt('04:00')->withoutOverlapping();
Schedule::command('pantau:prune-logs')->dailyAt('03:00');
