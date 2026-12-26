<?php

declare(strict_types=1);

namespace App\Core\Seo\Actions;

use App\Core\Content\Blocks\Media\MediaImage;
use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\EntryUrl;
use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use App\Core\I18n\SiteUrl;
use App\Core\Seo\Models\SeoMeta;
use App\Core\Seo\SeoPage;
use App\Core\Seo\Support\StructuredData;
use App\Core\Settings\Groups\GeneralSettings;
use App\Core\Settings\Groups\SeoSettings;
use App\Core\Settings\SettingsManager;
use App\Core\Site\Support\PublicFormat;
use App\Core\Themes\SiteDetails;

/**
 * The search engine head of each public page (task 1.16, docs/07), for `<x-seo>`:
 *
 * - Title: an editor's SEO title is the whole title; otherwise `Name | Site`. The home page is
 *   `Site | Tagline`.
 * - Description: the SEO description, else the excerpt (or the term description); the home
 *   page uses the "search engines" setting, else the tagline.
 * - Canonical: the SEO canonical, else the page's own address. Later pages of a list are their
 *   own canonical (`?page=N`), whatever the first page says.
 * - Robots: the editor's choice; search results are `noindex, follow`.
 * - Sharing image: the SEO image, else the featured image, else the site default, else the logo.
 * - Structured data: Organization or Person and WebSite on the home page, BlogPosting on posts,
 *   BreadcrumbList wherever there is a trail.
 *
 * The result goes through the `seo.page` filter, so a module can change any of it.
 */
final class BuildSeoPage
{
    public const SEPARATOR = ' | ';

    /** Descriptions are cut to this many characters. */
    private const DESCRIPTION_MAX = 300;

    private const SOCIAL_KEYS = ['social_instagram', 'social_telegram', 'social_linkedin', 'social_x', 'social_youtube'];

    public function __construct(
        private readonly SettingsManager $settings,
        private readonly SiteDetails $site,
        private readonly MediaResolver $media,
        private readonly HookManager $hooks,
        private readonly SiteLanguages $languages,
    ) {}

    /**
     * An entry of any content type (also the page chosen as the front page).
     *
     * @param  list<array{label: string, url: string|null}>  $breadcrumbs
     */
    public function entry(Entry $entry, array $breadcrumbs, ?MediaImage $featured, bool $isFrontPage = false): SeoPage
    {
        $entry->loadMissing('seo');
        /** @var SeoMeta|null $meta */
        $meta = $entry->seo;
        // Posts and other dated types are articles; pages and undated types are web pages.
        $isPost = $entry->contentType()->dated;

        $canonical = $meta->canonical ?? ($isFrontPage ? $this->homeUrl() : EntryUrl::url($entry));
        $description = self::clean($meta?->description)
            ?? self::clean($entry->excerpt)
            ?? ($isFrontPage ? $this->homeDescription() : null);
        $image = $this->shareImage($meta?->og_image_id, $featured);

        $schema = [];
        if ($isFrontPage) {
            $schema = $this->homeSchema($description);
        }
        if ($isPost) {
            $entry->loadMissing('author:id,name');
            $author = $entry->author;
            $schema[] = StructuredData::article(
                url: $canonical,
                headline: $entry->title,
                description: $description,
                image: $image,
                published: $entry->published_at !== null ? PublicFormat::iso($entry->published_at) : null,
                modified: $entry->updated_at !== null ? PublicFormat::iso($entry->updated_at) : null,
                language: $this->language(),
                author: $author !== null ? ['name' => $author->name, 'url' => SiteUrl::to('/author/'.$author->id)] : null,
                publisherId: $this->publisherId(),
            );
        }
        if (count($breadcrumbs) > 1) {
            $schema[] = StructuredData::breadcrumbList($breadcrumbs, $canonical);
        }

        return $this->filter(new SeoPage(
            title: $meta->title ?? ($isFrontPage ? $this->siteTitle() : $entry->title.self::SEPARATOR.$this->siteName()),
            description: $description,
            canonical: $canonical,
            robots: $meta?->robots,
            socialTitle: $meta->title ?? $entry->title,
            type: $isPost ? 'article' : 'website',
            image: $image,
            publishedTime: $isPost && $entry->published_at !== null ? PublicFormat::iso($entry->published_at) : null,
            modifiedTime: $isPost && $entry->updated_at !== null ? PublicFormat::iso($entry->updated_at) : null,
            schema: $schema,
        ), 'entry');
    }

    /** The home page when it shows the latest posts. */
    public function home(int $page, string $pageTitle, string $canonical): SeoPage
    {
        $description = $this->homeDescription();

        return $this->filter(new SeoPage(
            title: $page > 1 ? $pageTitle.self::SEPARATOR.$this->siteName() : $this->siteTitle(),
            description: $description,
            canonical: $canonical,
            robots: null,
            socialTitle: $this->siteName(),
            image: $this->shareImage(null, null),
            schema: $page > 1 ? [] : $this->homeSchema($description),
        ), 'home');
    }

    /**
     * A list of posts: the blog, a category or tag (with the term's SEO fields), an author or a
     * date archive.
     *
     * @param  list<array{label: string, url: string|null}>  $breadcrumbs
     */
    public function listing(string $pageTitle, ?string $description, string $canonical, array $breadcrumbs, int $page, ?Term $term = null): SeoPage
    {
        $meta = null;
        if ($term !== null) {
            $term->loadMissing('seo');
            /** @var SeoMeta|null $meta */
            $meta = $term->seo;
        }

        // The SEO title and canonical describe the first page; later pages keep their own.
        $title = $page === 1 && $meta?->title !== null ? $meta->title : $pageTitle.self::SEPARATOR.$this->siteName();
        $canonical = $page === 1 && $meta?->canonical !== null ? $meta->canonical : $canonical;

        return $this->filter(new SeoPage(
            title: $title,
            description: self::clean($meta?->description) ?? self::clean($description),
            canonical: $canonical,
            robots: $meta?->robots,
            socialTitle: $meta->title ?? $pageTitle,
            image: $this->shareImage($meta?->og_image_id, null),
            schema: count($breadcrumbs) > 1 ? [StructuredData::breadcrumbList($breadcrumbs, $canonical)] : [],
        ), 'list');
    }

    /** Search results: never indexed (docs/07), links still followed; no canonical. */
    public function search(string $pageTitle): SeoPage
    {
        return $this->filter(new SeoPage(
            title: $pageTitle.self::SEPARATOR.$this->siteName(),
            description: null,
            canonical: null,
            robots: 'noindex,follow',
            socialTitle: $pageTitle,
        ), 'search');
    }

    /** `Site | Tagline`, or the site name alone. */
    public function siteTitle(): string
    {
        $tagline = $this->site->get()['tagline'];

        return $tagline !== null ? $this->siteName().self::SEPARATOR.$tagline : $this->siteName();
    }

    private function siteName(): string
    {
        return $this->site->get()['name'];
    }

    /** The home page in the language of the page. */
    private function homeUrl(): string
    {
        return SiteUrl::to('/');
    }

    /** The main language's home page: it names the publisher, who is the same in every language. */
    private function mainHomeUrl(): string
    {
        return SiteUrl::to('/', Locale::default());
    }

    private function language(): string
    {
        return str_replace('_', '-', app()->getLocale());
    }

    private function homeDescription(): ?string
    {
        $description = SiteLanguages::current()->isDefault()
            ? $this->string(SeoSettings::name(), 'home_description')
            : $this->languages->text('home_description');

        return self::clean($description) ?? $this->site->get()['tagline'];
    }

    private function entityType(): string
    {
        return $this->string(SeoSettings::name(), 'entity_type') === SeoSettings::PERSON ? SeoSettings::PERSON : SeoSettings::ORGANIZATION;
    }

    private function publisherId(): string
    {
        return StructuredData::publisherId($this->entityType(), $this->mainHomeUrl());
    }

    /**
     * Organization (or Person) and WebSite, for the home page.
     *
     * @return list<array<string, mixed>>
     */
    private function homeSchema(?string $description): array
    {
        $general = GeneralSettings::name();
        $sameAs = [];
        foreach (self::SOCIAL_KEYS as $key) {
            $link = $this->string($general, $key);
            if ($link !== null) {
                $sameAs[] = $link;
            }
        }

        return [
            StructuredData::publisher($this->entityType(), [
                'name' => $this->siteName(),
                'url' => $this->mainHomeUrl(),
                'logo' => $this->site->get()['logo'],
                'description' => $description,
                'email' => $this->string($general, 'contact_email'),
                'telephone' => $this->string($general, 'contact_phone'),
                'address' => $this->languages->text('contact_address') ?? $this->string($general, 'contact_address'),
                'same_as' => $sameAs,
            ]),
            StructuredData::website($this->siteName(), $this->homeUrl(), $this->language(), $description, $this->publisherId()),
        ];
    }

    /**
     * The page's own sharing image (one query for it and the site default), else the given
     * fallback, else the site default, else the logo.
     */
    private function shareImage(?int $own, ?MediaImage $fallback): ?MediaImage
    {
        $defaultId = $this->settings->get(SeoSettings::name(), 'default_og_image_id');
        $defaultId = is_int($defaultId) ? $defaultId : null;

        $ids = [];
        if ($own !== null) {
            $ids[] = $own;
        }
        if ($fallback === null && $defaultId !== null) {
            $ids[] = $defaultId;
        }
        $found = $ids === [] ? [] : $this->media->images($ids);

        return ($own !== null ? ($found[$own] ?? null) : null)
            ?? $fallback
            ?? ($defaultId !== null ? ($found[$defaultId] ?? null) : null)
            ?? $this->site->get()['logo'];
    }

    private function string(string $group, string $key): ?string
    {
        $value = $this->settings->get($group, $key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function filter(SeoPage $page, string $context): SeoPage
    {
        $filtered = $this->hooks->applyFilters(CoreHooks::SEO_PAGE, $page, $context);

        return $filtered instanceof SeoPage ? $filtered : $page;
    }

    /** Plain text on one line, at most DESCRIPTION_MAX characters; null when empty. */
    private static function clean(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
        if ($text === '') {
            return null;
        }

        return mb_strlen($text, 'UTF-8') > self::DESCRIPTION_MAX
            ? rtrim(mb_substr($text, 0, self::DESCRIPTION_MAX - 1, 'UTF-8')).'…'
            : $text;
    }
}
