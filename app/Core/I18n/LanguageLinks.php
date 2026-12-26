<?php

declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryUrl;
use App\Core\PageCache\PageCache;
use App\Core\PageCache\PageCacheTags;

/**
 * The page being shown in the site's other languages: for the language switcher
 * (`$theme->languages()`) and the hreflang tags in the head. The page builders say which
 * addresses belong together; a language without a translation is left out of hreflang, and the
 * switcher links to that language's home page. Scoped: one page per request.
 */
final class LanguageLinks
{
    /** @var array<string, string> URL by language code, the page's own language included */
    private array $urls = [];

    public function __construct(
        private readonly SiteLanguages $languages,
        private readonly PageCacheTags $tags,
    ) {}

    /** The published translations of an entry. */
    public function forEntry(Entry $entry): void
    {
        if (! $this->languages->isMultilingual()) {
            return;
        }

        $this->urls = [$entry->locale->value => EntryUrl::url($entry)];
        if ($entry->translation_key === null) {
            return;
        }

        $translations = Entry::query()
            ->published()
            ->ofRegisteredType()
            ->where('translation_key', $entry->translation_key)
            ->whereKeyNot($entry->id)
            ->whereIn('locale', array_column($this->languages->enabled(), 'value'))
            ->get(['id', 'type', 'locale', 'slug']);
        foreach ($translations as $translation) {
            // A translation that moves or is unpublished changes this page's links too.
            $this->tags->add(PageCache::entry((int) $translation->id));
            $this->urls[$translation->locale->value] = EntryUrl::url($translation);
        }
    }

    /**
     * A page every language has (home, blog, an archive), whose path differs only by the prefix
     * or is given per language.
     *
     * @param  string|array<string, string>  $path  a path without prefix, or one by language code
     */
    public function forPath(string|array $path): void
    {
        $this->urls = [];
        foreach ($this->languages->enabled() as $locale) {
            $own = is_array($path) ? ($path[$locale->value] ?? null) : $path;
            if ($own !== null) {
                $this->urls[$locale->value] = SiteUrl::to($own, $locale);
            }
        }
    }

    /**
     * hreflang values and their addresses, with `x-default` for the main language. Empty unless
     * the page exists in two languages and `$canonical` is its own address: later pages of a
     * list, and pages whose canonical points elsewhere, must not claim translations.
     *
     * @return array<string, string>
     */
    public function hreflang(?string $canonical): array
    {
        $own = $this->urls[SiteLanguages::current()->value] ?? null;
        if (count($this->urls) < 2 || $own === null || $canonical === null || rawurldecode($own) !== rawurldecode($canonical)) {
            return [];
        }

        $links = $this->urls;
        $main = $this->urls[Locale::default()->value] ?? null;
        if ($main !== null) {
            $links['x-default'] = $main;
        }

        return $links;
    }

    /**
     * One link per language that is on, for a language switcher; empty on a one-language site.
     *
     * @return list<array{code: string, label: string, url: string, direction: string, current: bool, translated: bool}>
     */
    public function switcher(): array
    {
        $enabled = $this->languages->enabled();
        if (count($enabled) < 2) {
            return [];
        }

        return array_map(fn (Locale $locale): array => [
            'code' => $locale->value,
            'label' => $locale->label(),
            'url' => $this->urls[$locale->value] ?? SiteUrl::to('/', $locale),
            'direction' => $locale->isRtl() ? 'rtl' : 'ltr',
            'current' => $locale === SiteLanguages::current(),
            'translated' => isset($this->urls[$locale->value]),
        ], $enabled);
    }
}
