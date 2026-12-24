<?php

namespace App\Http\Controllers;

use App\Models\ContentPage;
use App\Models\Trip;
use Illuminate\Http\Response;

/**
 * Serves /sitemap.xml for search engines. Lists only pages a guest can
 * open: the static marketing pages, published content pages and public
 * (open) trips that are not archived.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            ...$this->staticUrls(),
            ...$this->contentPageUrls(),
            ...$this->openTripUrls(),
        ];

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * @return list<array{loc: string, lastmod: string|null, changefreq: string, priority: string}>
     */
    private function staticUrls(): array
    {
        return [
            $this->entry(route('home'), null, 'daily', '1.0'),
            $this->entry(route('open-trips.index'), null, 'daily', '0.9'),
            $this->entry(route('pricing'), null, 'monthly', '0.6'),
            $this->entry(route('contact'), null, 'yearly', '0.4'),
        ];
    }

    /**
     * @return list<array{loc: string, lastmod: string|null, changefreq: string, priority: string}>
     */
    private function contentPageUrls(): array
    {
        return ContentPage::query()
            ->published()
            ->ordered()
            ->get()
            ->map(fn (ContentPage $page): array => $this->entry(
                url($page->url()),
                $page->updated_at?->toAtomString(),
                'monthly',
                '0.3',
            ))
            ->all();
    }

    /**
     * @return list<array{loc: string, lastmod: string|null, changefreq: string, priority: string}>
     */
    private function openTripUrls(): array
    {
        return Trip::query()
            ->published()
            ->active()
            ->orderByDesc('updated_at')
            ->get(['_id', 'updated_at'])
            ->map(fn (Trip $trip): array => $this->entry(
                route('open-trips.show', $trip),
                $trip->updated_at?->toAtomString(),
                'weekly',
                '0.8',
            ))
            ->all();
    }

    /**
     * @return array{loc: string, lastmod: string|null, changefreq: string, priority: string}
     */
    private function entry(string $loc, ?string $lastmod, string $changefreq, string $priority): array
    {
        return [
            'loc' => $loc,
            'lastmod' => $lastmod,
            'changefreq' => $changefreq,
            'priority' => $priority,
        ];
    }
}
