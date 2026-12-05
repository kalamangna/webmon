<?php

namespace Database\Seeders;

use App\Models\Website;
use Illuminate\Database\Seeder;

class WebsiteSeeder extends Seeder
{
    /**
     * Mengisi data awal daftar website OPD, Kecamatan, Kelurahan, dan Desa Kabupaten Sinjai.
     */
    public function run(): void
    {
        $defaultApiKey = env('DEFAULT_MONITORING_API_KEY');

        $entities = [
            // --- OPD ---
            [
                'name' => 'Dinas Komunikasi, Informatika dan Persandian',
                'slug' => 'diskominfo',
                'category' => 'opd',
                'parent_region' => 'Pemerintah Kabupaten Sinjai',
                'domain' => 'diskominfo.sinjaikab.go.id',
                'url' => 'https://diskominfo.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Badan Perencanaan Pembangunan Daerah',
                'slug' => 'bappeda',
                'category' => 'opd',
                'parent_region' => 'Pemerintah Kabupaten Sinjai',
                'domain' => 'bappeda.sinjaikab.go.id',
                'url' => 'https://bappeda.sinjaikab.go.id',
                'api_key' => null,
                'is_active' => true,
            ],
            [
                'name' => 'RSUD Sinjai',
                'slug' => 'rsud',
                'category' => 'opd',
                'parent_region' => 'Pemerintah Kabupaten Sinjai',
                'domain' => 'rsud.sinjaikab.go.id',
                'url' => 'https://rsud.sinjaikab.go.id',
                'api_key' => null,
                'is_active' => true,
            ],

            // --- KECAMATAN ---
            [
                'name' => 'Kecamatan Sinjai Utara',
                'slug' => 'kec-sinjai-utara',
                'category' => 'kecamatan',
                'parent_region' => 'Kabupaten Sinjai',
                'domain' => 'sinjaiutara.sinjaikab.go.id',
                'url' => 'https://sinjaiutara.sinjaikab.go.id',
                'api_key' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Kecamatan Bulupoddo',
                'slug' => 'kec-bulupoddo',
                'category' => 'kecamatan',
                'parent_region' => 'Kabupaten Sinjai',
                'domain' => 'bulupoddo.sinjaikab.go.id',
                'url' => 'https://bulupoddo.sinjaikab.go.id',
                'api_key' => null,
                'is_active' => true,
            ],

            // --- KELURAHAN (13 Kelurahan dari cms-kelurahan) ---
            [
                'name' => 'Kelurahan Alehanuae',
                'slug' => 'kel-alehanuae',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Utara',
                'domain' => 'alehanuae.sinjaikab.go.id',
                'url' => 'https://alehanuae.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Balangnipa',
                'slug' => 'kel-balangnipa',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Utara',
                'domain' => 'balangnipa.sinjaikab.go.id',
                'url' => 'https://balangnipa.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Biringere',
                'slug' => 'kel-biringere',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Utara',
                'domain' => 'biringere.sinjaikab.go.id',
                'url' => 'https://biringere.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Bongki',
                'slug' => 'kel-bongki',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Utara',
                'domain' => 'bongki.sinjaikab.go.id',
                'url' => 'https://bongki.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Lamatti Rilau',
                'slug' => 'kel-lamatti-rilau',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Utara',
                'domain' => 'lamattirilau.sinjaikab.go.id',
                'url' => 'https://lamattirilau.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Lappa',
                'slug' => 'kel-lappa',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Utara',
                'domain' => 'lappa.sinjaikab.go.id',
                'url' => 'https://lappa.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Balakia',
                'slug' => 'kel-balakia',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Barat',
                'domain' => 'balakia.sinjaikab.go.id',
                'url' => 'https://balakia.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Tassililu',
                'slug' => 'kel-tassililu',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Barat',
                'domain' => 'tassililu.sinjaikab.go.id',
                'url' => 'https://tassililu.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Sangiasseri',
                'slug' => 'kel-sangiasseri',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Selatan',
                'domain' => 'sangiasseri.sinjaikab.go.id',
                'url' => 'https://sangiasseri.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Samataring',
                'slug' => 'kel-samataring',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Timur',
                'domain' => 'samataring.sinjaikab.go.id',
                'url' => 'https://samataring.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Samaenre',
                'slug' => 'kel-samaenre',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Tengah',
                'domain' => 'samaenre.sinjaikab.go.id',
                'url' => 'https://samaenre.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Pasir Putih',
                'slug' => 'kel-pasir-putih',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Sinjai Borong',
                'domain' => 'pasirputih.sinjaikab.go.id',
                'url' => 'https://pasirputih.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Kelurahan Mannanti',
                'slug' => 'kel-mannanti',
                'category' => 'kelurahan',
                'parent_region' => 'Kecamatan Tellu Limpoe',
                'domain' => 'mannanti.sinjaikab.go.id',
                'url' => 'https://mannanti.sinjaikab.go.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],

            // --- DESA (7 Desa dari cms-desa) ---
            [
                'name' => 'Desa Tompobulu',
                'slug' => 'desa-tompobulu',
                'category' => 'desa',
                'parent_region' => 'Kecamatan Bulupoddo',
                'domain' => 'tompobulu.desa.id',
                'url' => 'https://tompobulu.desa.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Desa Lamatti Riattang',
                'slug' => 'desa-lamattiriattang',
                'category' => 'desa',
                'parent_region' => 'Kecamatan Bulupoddo',
                'domain' => 'lamattiriattang.desa.id',
                'url' => 'https://lamattiriattang.desa.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Desa Lappacinrana',
                'slug' => 'desa-lappacinrana',
                'category' => 'desa',
                'parent_region' => 'Kecamatan Bulupoddo',
                'domain' => 'lappacinrana.desa.id',
                'url' => 'https://lappacinrana.desa.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Desa Duampanuae',
                'slug' => 'desa-duampanuae',
                'category' => 'desa',
                'parent_region' => 'Kecamatan Bulupoddo',
                'domain' => 'duampanuae.desa.id',
                'url' => 'https://duampanuae.desa.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Desa Massaile',
                'slug' => 'desa-massaile',
                'category' => 'desa',
                'parent_region' => 'Kecamatan Tellu Limpoe',
                'domain' => 'massaile.desa.id',
                'url' => 'https://massaile.desa.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Desa Panaikang',
                'slug' => 'desa-panaikang',
                'category' => 'desa',
                'parent_region' => 'Kecamatan Sinjai Timur',
                'domain' => 'panaikang.desa.id',
                'url' => 'https://panaikang.desa.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
            [
                'name' => 'Desa Alenangka',
                'slug' => 'desa-alenangka',
                'category' => 'desa',
                'parent_region' => 'Kecamatan Sinjai Selatan',
                'domain' => 'alenangka.desa.id',
                'url' => 'https://alenangka.desa.id',
                'api_key' => $defaultApiKey,
                'is_active' => true,
            ],
        ];

        foreach ($entities as $entity) {
            Website::updateOrCreate(['domain' => $entity['domain']], $entity);
        }
    }
}
