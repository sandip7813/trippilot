<?php

namespace App\Support;

/**
 * Search and link-preview tags for one public page. Controllers pass
 * toHead() as the `head` prop: app.blade.php prints it into the first HTML
 * response, so crawlers that do not run JavaScript see it, and Inertia's
 * `serverHead` option keeps it in sync on client-side navigation.
 */
final readonly class PageMeta
{
    private const string DEFAULT_IMAGE = 'images/og-default.jpg';

    /**
     * @param  string  $path  canonical path on this site, e.g. /open-trips
     * @param  string|null  $imageUrl  absolute URL; the wide site image is used when null
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public string $path,
        public ?string $imageUrl = null,
        public bool $isIndexable = true,
    ) {}

    /**
     * Tags for every page that does not describe itself: signed-in, admin and
     * auth pages, which search engines should not list.
     *
     * @return list<string>
     */
    public static function privateHead(): array
    {
        return [
            self::titleTag((string) config('app.name')),
            self::robotsTag(),
        ];
    }

    /**
     * The same page with its text replaced; null keeps the current text.
     */
    public function withText(?string $title, ?string $description): self
    {
        return new self(
            title: $title ?? $this->title,
            description: $description ?? $this->description,
            path: $this->path,
            imageUrl: $this->imageUrl,
            isIndexable: $this->isIndexable,
        );
    }

    /**
     * Each tag carries a `data-inertia` key so Inertia replaces it instead of
     * adding a second copy.
     *
     * @return list<string>
     */
    public function toHead(): array
    {
        $siteName = (string) config('app.name');
        $url = rtrim((string) config('app.url'), '/').'/'.ltrim($this->path, '/');

        $tags = [
            self::titleTag("{$this->title} - {$siteName}"),
            '<link data-inertia="canonical" rel="canonical" href="'.e($url).'">',
            self::propertyTag('og:type', 'website'),
            self::propertyTag('og:site_name', $siteName),
            self::propertyTag('og:title', $this->title),
            self::propertyTag('og:url', $url),
            self::propertyTag('og:image', $this->imageUrl ?? asset(self::DEFAULT_IMAGE)),
            self::nameTag('twitter:card', $this->imageUrl === null ? 'summary_large_image' : 'summary'),
        ];

        if (filled($this->description)) {
            $tags[] = self::nameTag('description', $this->description);
            $tags[] = self::propertyTag('og:description', $this->description);
        }

        if (! $this->isIndexable) {
            $tags[] = self::robotsTag();
        }

        return $tags;
    }

    private static function titleTag(string $title): string
    {
        return '<title data-inertia="">'.e($title).'</title>';
    }

    private static function robotsTag(): string
    {
        return self::nameTag('robots', 'noindex');
    }

    private static function nameTag(string $name, string $content): string
    {
        return '<meta data-inertia="'.$name.'" name="'.$name.'" content="'.e($content).'">';
    }

    private static function propertyTag(string $property, string $content): string
    {
        return '<meta data-inertia="'.$property.'" property="'.$property.'" content="'.e($content).'">';
    }
}
