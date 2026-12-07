<?php

namespace Tests\Feature;

use App\Models\UptimeLog;
use App\Models\Website;
use Database\Seeders\WebsiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicStatusPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_status_portal_renders_safe_metrics_and_hides_sensitive_telemetry(): void
    {
        config(['app.name' => 'WebMon Sinjai']);

        Website::create([
            'name' => 'Desa Tompobulu',
            'slug' => 'desa-tompobulu',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Bulupoddo',
            'platform' => 'CMS Desa',
            'domain' => 'tompobulu.desa.id',
            'url' => 'https://tompobulu.desa.id',
            'api_key' => 'super-secret-token-should-never-leak',
            'current_status' => 'online',
            'last_http_code' => 200,
            'last_response_time_ms' => 145,
            'last_checked_at' => now(),
            'ssl_days_left' => 60,
            'posts_30d' => 7,
            'backup_status' => 'overdue',
            'cms_version' => '1.35.2',
            'total_citizens' => 3456,
            'is_active' => true,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('WebMon Sinjai');
        $response->assertSee('Desa Tompobulu');
        $response->assertSee('CMS Desa');
        $response->assertSee('tompobulu.desa.id');
        $response->assertSee('Online');
        $response->assertSee('7 artikel');
        $response->assertDontSee('super-secret-token-should-never-leak');
        $response->assertDontSee('1.35.2');
        $response->assertDontSee('3456');
        $response->assertDontSee('/admin');
        $this->get('/admin')->assertStatus(404);
    }

    public function test_public_status_portal_supports_category_and_search_filters(): void
    {
        Website::create([
            'name' => 'Kelurahan Balangnipa',
            'slug' => 'kel-balangnipa',
            'category' => 'kelurahan',
            'parent_region' => 'Kecamatan Sinjai Utara',
            'domain' => 'balangnipa.sinjaikab.go.id',
            'url' => 'https://balangnipa.sinjaikab.go.id',
            'current_status' => 'online',
            'is_active' => true,
        ]);

        Website::create([
            'name' => 'Desa Panaikang',
            'slug' => 'desa-panaikang',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Timur',
            'domain' => 'panaikang.desa.id',
            'url' => 'https://panaikang.desa.id',
            'current_status' => 'offline',
            'is_active' => true,
        ]);

        $response = $this->get('/?category=kelurahan&search=Balangnipa');

        $response->assertStatus(200);
        $response->assertSee('Kelurahan Balangnipa');
        $response->assertDontSee('Desa Panaikang');
    }

    public function test_public_website_detail_page_renders_uptime_history_and_blocks_inactive(): void
    {
        $active = Website::create([
            'name' => 'Kelurahan Bongki',
            'slug' => 'kel-bongki',
            'category' => 'kelurahan',
            'parent_region' => 'Kecamatan Sinjai Utara',
            'domain' => 'bongki.sinjaikab.go.id',
            'url' => 'https://bongki.sinjaikab.go.id',
            'current_status' => 'online',
            'ssl_days_left' => 45,
            'posts_30d' => 4,
            'is_active' => true,
        ]);

        $active->uptimeLogs()->create([
            'is_online' => true,
            'http_status' => 200,
            'response_time_ms' => 110,
            'checked_at' => now(),
        ]);

        $inactive = Website::create([
            'name' => 'Domain Nonaktif',
            'slug' => 'domain-nonaktif',
            'category' => 'opd',
            'domain' => 'nonaktif.sinjaikab.go.id',
            'url' => 'https://nonaktif.sinjaikab.go.id',
            'is_active' => false,
        ]);

        $this->get('/status/kel-bongki')
            ->assertStatus(200)
            ->assertSee('Kelurahan Bongki')
            ->assertSee('100%');

        $this->get('/status/domain-nonaktif')->assertStatus(404);

        Website::create([
            'name' => 'Desa Bonto Katute',
            'slug' => 'desa-bonto-katute',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Borong',
            'domain' => 'bontokatute.desa.id',
            'url' => 'https://bontokatute.desa.id',
            'current_status' => 'unregistered',
            'is_active' => false,
        ]);

        $this->get('/?status=unregistered')
            ->assertStatus(200)
            ->assertSee('Desa Bonto Katute')
            ->assertSee('Belum Aktif')
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        Website::create([
            'name' => 'Desa Biji Nangka',
            'slug' => 'desa-biji-nangka',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Borong',
            'domain' => 'bijinangka.desa.id',
            'url' => 'https://bijinangka.desa.id',
            'current_status' => 'waf_protected',
            'is_active' => true,
            'is_waf_protected' => true,
        ]);

        $this->get('/?status=waf_protected')
            ->assertStatus(200)
            ->assertSee('Desa Biji Nangka')
            ->assertSee('Dilindungi WAF');

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/status/kel-bongki', false)
            ->assertSee('/status/desa-bonto-katute', false);
    }

    public function test_website_seeder_populates_all_kelurahan_and_desa(): void
    {
        $this->seed(WebsiteSeeder::class);

        $this->assertEquals(13, Website::where('category', 'kelurahan')->count());
        $this->assertEquals(7, Website::where('category', 'desa')->count());
        $this->assertDatabaseHas('websites', ['domain' => 'alehanuae.sinjaikab.go.id']);
        $this->assertDatabaseHas('websites', ['domain' => 'alenangka.desa.id']);
    }

    public function test_public_status_supports_platform_filter_sort_and_ssl_details(): void
    {
        Website::create([
            'name' => 'Desa Tongke-Tongke',
            'slug' => 'desa-tongke-tongke',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Timur',
            'domain' => 'tongke-tongke.desa.id',
            'url' => 'https://tongke-tongke.desa.id',
            'platform' => 'CMS Desa',
            'current_status' => 'up',
            'is_active' => true,
            'ssl_days_left' => 60,
            'ssl_issuer' => "Let's Encrypt",
            'ssl_expires_at' => now()->addDays(60),
            'posts_30d' => 12,
            'latest_post_at' => now()->subDays(2),
        ]);

        Website::create([
            'name' => 'Desa Panaikang',
            'slug' => 'desa-panaikang',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Timur',
            'domain' => 'panaikang.desa.id',
            'url' => 'https://panaikang.desa.id',
            'platform' => 'CMS Desa',
            'current_status' => 'up',
            'is_active' => true,
        ]);

        Website::create([
            'name' => 'Dinas Komunikasi',
            'slug' => 'dinas-komunikasi',
            'category' => 'opd',
            'parent_region' => 'Kabupaten Sinjai',
            'domain' => 'kominfo.sinjaikab.go.id',
            'url' => 'https://kominfo.sinjaikab.go.id',
            'platform' => 'WordPress',
            'current_status' => 'up',
            'is_active' => true,
        ]);

        $this->get('/?platform=CMS%20Desa&sort=name_asc')
            ->assertStatus(200)
            ->assertSeeInOrder(['Desa Panaikang', 'Desa Tongke-Tongke'])
            ->assertDontSee('Dinas Komunikasi')
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get('/status/desa-tongke-tongke')
            ->assertStatus(200)
            ->assertSee("Let's Encrypt")
            ->assertSee('Berakhir')
            ->assertSee('Terakhir');
    }

    public function test_public_status_renders_global_banner_active_filter_chips_and_latency_trend(): void
    {
        $website = Website::create([
            'name' => 'Desa Bonto Tengnga',
            'slug' => 'desa-bonto-tengnga',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Borong',
            'domain' => 'bontotengnga.desa.id',
            'url' => 'https://bontotengnga.desa.id',
            'platform' => 'CMS Desa',
            'current_status' => 'online',
            'is_active' => true,
        ]);

        UptimeLog::create([
            'website_id' => $website->id,
            'is_online' => true,
            'http_status' => 200,
            'response_time_ms' => 320,
            'checked_at' => now()->subHours(2),
        ]);

        UptimeLog::create([
            'website_id' => $website->id,
            'is_online' => true,
            'http_status' => 200,
            'response_time_ms' => 4500,
            'checked_at' => now()->subHour(),
        ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Semua website aktif berjalan normal');

        $this->get('/?platform=CMS%20Desa&sort=name_asc')
            ->assertStatus(200)
            ->assertSee('Platform: CMS Desa')
            ->assertSee('Urutan: Nama A sampai Z');

        $this->get('/status/desa-bonto-tengnga')
            ->assertStatus(200)
            ->assertSee('Tren Latensi')
            ->assertSee('bg-amber-500', false);

        Website::create([
            'name' => 'Desa Arabika',
            'slug' => 'desa-arabika',
            'category' => 'desa',
            'parent_region' => 'Kecamatan Sinjai Barat',
            'domain' => 'arabika.desa.id',
            'url' => 'https://arabika.desa.id',
            'current_status' => 'offline',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Lihat Gangguan');
    }
}
