<?php

namespace App\Http\Controllers\Admin\Super;

use App\Enums\SeoPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSeoSettingsRequest;
use App\Models\ContentPage;
use App\Models\Trip;
use App\Services\Admin\PageSeo;
use App\Services\Trips\OpenTripPageMeta;
use App\Services\Trips\OpenTripPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lets super admins edit the search title and description of every page
 * listed in the sitemap: fixed pages, content pages and open trips.
 */
class SeoSettingsController extends Controller
{
    public function __construct(private PageSeo $pageSeo) {}

    public function show(Request $request, OpenTripPresenter $presenter, OpenTripPageMeta $tripMeta): Response
    {
        $search = trim($request->string('search')->toString());

        $trips = Trip::query()
            ->published()
            ->active()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$search}%")
                ->orWhere('destination.label', 'like', "%{$search}%")))
            ->orderByDesc('published_at')
            ->orderByDesc('_id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Trip $trip) use ($presenter, $tripMeta): array {
                $default = $tripMeta->build($trip, $presenter->card($trip));

                return $this->item(PageSeo::tripKey($trip), (string) $trip->title, $default->path, $default->title, $default->description);
            });

        return Inertia::render('admin/super/Seo', [
            'mainPages' => array_map(
                fn (SeoPage $page): array => $this->item($page->value, $page->label(), $page->path(), $page->defaultTitle(), $page->defaultDescription()),
                SeoPage::cases(),
            ),
            'contentPages' => ContentPage::query()
                ->published()
                ->ordered()
                ->get()
                ->map(fn (ContentPage $page): array => $this->item(PageSeo::contentPageKey($page), $page->title, $page->url(), $page->title, $page->description))
                ->all(),
            'trips' => $trips,
            'search' => $search,
        ]);
    }

    public function update(UpdateSeoSettingsRequest $request): RedirectResponse
    {
        $this->pageSeo->update(
            $request->validated('page'),
            $request->validated('title'),
            $request->validated('description'),
            $request->user(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('SEO text saved.'),
        ]);

        return back();
    }

    /**
     * @return array{key: string, label: string, path: string, title: string|null, description: string|null, default_title: string, default_description: string|null}
     */
    private function item(string $key, string $label, string $path, string $defaultTitle, ?string $defaultDescription): array
    {
        $stored = $this->pageSeo->stored()[$key] ?? null;

        return [
            'key' => $key,
            'label' => $label,
            'path' => $path,
            'title' => $stored['title'] ?? null,
            'description' => $stored['description'] ?? null,
            'default_title' => $defaultTitle,
            'default_description' => $defaultDescription,
        ];
    }
}
