<?php

namespace Tests\Feature;

use App\Models\Website;
use App\Services\SinjaiEmailsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SinjaiEmailsSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_syncs_new_and_existing_websites_from_sinjai_emails_api(): void
    {
        config([
            'services.sinjai_emails.url' => 'https://tte.sinjaikab.go.id',
            'services.sinjai_emails.token' => 'test-gateway-token',
        ]);

        Website::create([
            'name' => 'Inspektorat Daerah',
            'slug' => 'itda',
            'category' => 'opd',
            'parent_region' => 'Pemerintah Kabupaten Sinjai',
            'platform' => 'Blogger',
            'domain' => 'itda.sinjaikab.go.id',
            'url' => 'https://itda.sinjaikab.go.id',
            'is_active' => true,
        ]);

        Http::fake([
            'https://tte.sinjaikab.go.id/api/v1/websites' => Http::response([
                'status' => 'success',
                'count' => 3,
                'data' => [
                    [
                        'name' => 'Inspektorat Daerah',
                        'domain' => 'itda.sinjaikab.go.id',
                        'category' => 'opd',
                        'parent_region' => 'Pemerintah Kabupaten Sinjai',
                        'platform' => 'CMS OPD',
                        'status' => 'AKTIF',
                        'keterangan' => null,
                    ],
                    [
                        'name' => 'Desa Biji Nangka',
                        'domain' => 'bijinangka.desa.id',
                        'category' => 'desa',
                        'parent_region' => 'Kecamatan Sinjai Borong',
                        'platform' => 'SIDEKA-NG',
                        'status' => 'AKTIF',
                        'keterangan' => null,
                    ],
                    [
                        'name' => 'Desa Aska',
                        'domain' => 'aska.desa.id',
                        'category' => 'desa',
                        'parent_region' => 'Kecamatan Sinjai Selatan',
                        'platform' => null,
                        'status' => 'NONAKTIF',
                        'keterangan' => 'Belum registrasi domain',
                    ],
                ],
            ], 200),
        ]);

        $result = (new SinjaiEmailsSyncService)->sync();

        $this->assertEquals('success', $result['status']);
        $this->assertEquals(2, $result['created']);
        $this->assertEquals(1, $result['updated']);

        // Platform yang sudah disesuaikan di webmon tidak tertimpa
        $this->assertEquals('Blogger', Website::where('domain', 'itda.sinjaikab.go.id')->first()->platform);

        $sideka = Website::where('domain', 'bijinangka.desa.id')->first();
        $this->assertTrue($sideka->is_waf_protected);
        $this->assertEquals('SIDEKA-NG', $sideka->platform);

        $unregistered = Website::where('domain', 'aska.desa.id')->first();
        $this->assertFalse($unregistered->is_active);
        $this->assertEquals('unregistered', $unregistered->current_status);
    }
}
