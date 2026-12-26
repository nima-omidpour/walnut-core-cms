<?php

declare(strict_types=1);

namespace App\Core\Seo\View;

use App\Core\Content\Support\JsonLd;
use App\Core\I18n\LanguageLinks;
use App\Core\Seo\Actions\BuildSeoPage;
use App\Core\Seo\SeoPage;
use App\Core\Seo\Support\AbsoluteUrl;
use App\Core\Seo\Support\StructuredData;
use App\Core\Themes\SiteDetails;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-seo :page="$seo ?? null" />`: the search engine part of a public page's `<head>` (task
 * 1.16): title, description, canonical, robots, Open Graph, Twitter card and JSON-LD. Every
 * layout prints it instead of its own `<title>`.
 *
 * Views without a SeoPage (the preview, 404, maintenance) get a title only: their `title`
 * section followed by the site name, or the site name alone. Those views add their own robots
 * meta tag.
 */
final class SeoHead extends Component
{
    public function __construct(public ?SeoPage $page = null) {}

    public function render(): View
    {
        $site = app(SiteDetails::class)->get();
        $page = $this->page;

        if ($page === null) {
            // Section content is stored escaped; decode it so {{ }} escapes it exactly once.
            $section = trim(html_entity_decode(strip_tags(app('view')->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return view('seo.head', [
                'page' => null,
                'title' => $section !== '' ? $section.BuildSeoPage::SEPARATOR.$site['name'] : $site['name'],
            ]);
        }

        return view('seo.head', [
            'page' => $page,
            'title' => $page->title,
            'siteName' => $site['name'],
            'locale' => self::ogLocale(app()->getLocale()),
            'hreflang' => app(LanguageLinks::class)->hreflang($page->canonical),
            'imageUrl' => $page->image !== null ? AbsoluteUrl::of($page->image->url) : null,
            'jsonLd' => $page->schema === [] ? null : JsonLd::script(StructuredData::graph($page->schema)),
        ]);
    }

    /** `fa` → `fa_IR`, `en` → `en_US`; a locale with a region is kept. */
    private static function ogLocale(string $locale): string
    {
        $locale = str_replace('-', '_', $locale);
        if (str_contains($locale, '_')) {
            return $locale;
        }

        return match ($locale) {
            'fa' => 'fa_IR',
            'en' => 'en_US',
            'ar' => 'ar_AR',
            default => $locale,
        };
    }
}
