<?php

namespace App\Services\Admin;

use App\Enums\SeoPage;
use App\Models\ContentPage;
use App\Models\SeoSetting;
use App\Models\Trip;
use App\Models\User;
use App\Support\PageMeta;
use Illuminate\Support\Facades\Cache;

/**
 * Reads and updates the search text of public pages. Text set by a super
 * admin is stored in the database; a blank field falls back to the page's
 * own default, so a page is never left without a title.
 *
 * Pages are identified by key: a SeoPage value for the fixed pages,
 * content_page:{id} for content pages and trip:{id} for open trips.
 */
class PageSeo
{
    private const string CACHE_KEY = 'seo_settings:all';

    private const string CONTENT_PAGE_PREFIX = 'content_page:';

    private const string TRIP_PREFIX = 'trip:';

    public static function contentPageKey(ContentPage $page): string
    {
        return self::CONTENT_PAGE_PREFIX.$page->id;
    }

    public static function tripKey(Trip $trip): string
    {
        return self::TRIP_PREFIX.$trip->id;
    }

    /**
     * @param  string|null  $path  canonical path when it differs from the page's own, e.g. ?page=2
     */
    public function meta(SeoPage $page, ?string $path = null): PageMeta
    {
        return $this->apply($page->value, new PageMeta(
            title: $page->defaultTitle(),
            description: $page->defaultDescription(),
            path: $path ?? $page->path(),
        ));
    }

    /**
     * Replace a page's default text with what a super admin has set.
     */
    public function apply(string $key, PageMeta $default): PageMeta
    {
        $stored = $this->stored()[$key] ?? null;

        return $stored === null
            ? $default
            : $default->withText($stored['title'], $stored['description']);
    }

    /**
     * Text set by super admins, without the defaults.
     *
     * @return array<string, array{title: string|null, description: string|null}> by page key
     */
    public function stored(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => SeoSetting::query()
            ->get()
            ->mapWithKeys(fn (SeoSetting $setting): array => [$setting->page => [
                'title' => $setting->title,
                'description' => $setting->description,
            ]])
            ->all());
    }

    /**
     * Whether the key belongs to a page visitors can open.
     */
    public function isPublicPage(string $key): bool
    {
        return match (true) {
            str_starts_with($key, self::CONTENT_PAGE_PREFIX) => ContentPage::query()
                ->published()
                ->whereKey(substr($key, strlen(self::CONTENT_PAGE_PREFIX)))
                ->exists(),
            str_starts_with($key, self::TRIP_PREFIX) => Trip::query()
                ->published()
                ->whereKey(substr($key, strlen(self::TRIP_PREFIX)))
                ->exists(),
            default => SeoPage::tryFrom($key) !== null,
        };
    }

    public function update(string $key, ?string $title, ?string $description, User $updatedBy): void
    {
        if ($title === null && $description === null) {
            SeoSetting::query()->where('page', $key)->delete();
        } else {
            SeoSetting::query()->updateOrCreate(
                ['page' => $key],
                ['title' => $title, 'description' => $description, 'updated_by' => $updatedBy->id],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }
}
