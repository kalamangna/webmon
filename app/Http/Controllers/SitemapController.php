<?php

namespace App\Http\Controllers;

use App\Models\Website;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * Menghasilkan sitemap XML dinamis untuk portal status publik.
     */
    public function index(): Response
    {
        $websites = Website::query()
            ->where(function ($query) {
                $query->where('is_active', true)
                    ->orWhere('current_status', 'unregistered');
            })
            ->orderBy('slug')
            ->get(['slug', 'updated_at']);

        $xml = view('public.sitemap', [
            'websites' => $websites,
        ])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
