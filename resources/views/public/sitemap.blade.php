<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('status.index') }}</loc>
        <changefreq>hourly</changefreq>
        <priority>1.0</priority>
    </url>
@foreach ($websites as $website)
    <url>
        <loc>{{ route('status.show', $website->slug) }}</loc>
        @if ($website->updated_at)
        <lastmod>{{ $website->updated_at->toAtomString() }}</lastmod>
        @endif
        <changefreq>daily</changefreq>
        <priority>0.7</priority>
    </url>
@endforeach
</urlset>
