<?php

declare(strict_types=1);

namespace App\Core\Seo\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Support\EntryUrl;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\SiteLanguages;
use App\Core\I18n\SiteUrl;
use App\Core\Site\Actions\ListPublishedPosts;
use App\Core\Site\Support\TermTrail;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Writes the sitemaps as static files in `public/` (task 1.18, docs/07): `sitemap.xml`, an index,
 * and `sitemap-1.xml`, `sitemap-2.xml`... of at most 50,000 URLs each. Every file is written to a
 * temporary name and renamed, so crawlers never read a half-written one; chunks left over from a
 * bigger earlier run are deleted.
 *
 * Listed: the home page, the blog, the archives of custom content types, published entries of
 * every registered type, and categories and tags that have a published post. Left out: anything whose SEO robots setting says `noindex`, drafts,
 * scheduled and trashed entries, and languages that are switched off. Each language that is on has
 * its own home page, lists and entries (ADR 0020).
 */
final class BuildSitemaps
{
    public function __construct(private readonly SiteLanguages $languages) {}

    public const MAX_URLS = 50000;

    public const INDEX = 'sitemap.xml';

    /** Run by the queued job (BuildSitemapsJob), the daily schedule and `sitemap:build`. */
    public function handle(?string $directory = null, int $maxUrls = self::MAX_URLS): int
    {
        $directory ??= public_path();
        $written = [];
        $handle = null;
        $count = 0;
        $chunk = 0;
        $latest = null;

        try {
            foreach ($this->allUrls() as $url) {
                if ($handle === null || $count >= $maxUrls) {
                    $this->close($handle);
                    $chunk++;
                    $handle = $this->open($directory, $chunk, $written);
                    $count = 0;
                }
                $lastmod = $url['lastmod'] === null ? '' : '<lastmod>'.$url['lastmod']->toAtomString().'</lastmod>';
                fwrite($handle, '<url><loc>'.self::escape($url['loc']).'</loc>'.$lastmod."</url>\n");
                $count++;
                if ($url['lastmod'] !== null && ($latest === null || $url['lastmod']->greaterThan($latest))) {
                    $latest = $url['lastmod'];
                }
            }
            $this->close($handle);

            // A site without URLs still gets one valid, empty chunk.
            if ($chunk === 0) {
                $chunk = 1;
                $handle = $this->open($directory, 1, $written);
                $this->close($handle);
            }

            $this->publish($directory, $written, $latest ?? now());
        } finally {
            foreach ($written as $temporary => $final) {
                if (is_file($temporary)) {
                    @unlink($temporary);
                }
            }
        }

        return $chunk;
    }

    /**
     * @return Generator<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function allUrls(): Generator
    {
        $before = app()->getLocale();
        try {
            foreach ($this->languages->enabled() as $locale) {
                // The public queries and addresses follow the application's language.
                app()->setLocale($locale->value);
                foreach ($this->urls() as $url) {
                    yield $url;
                }
            }
        } finally {
            app()->setLocale($before);
        }
    }

    /**
     * The addresses in the current language.
     *
     * @return Generator<int, array{loc: string, lastmod: Carbon|null}>
     */
    private function urls(): Generator
    {
        yield ['loc' => SiteUrl::to('/'), 'lastmod' => null];

        $hasPosts = ListPublishedPosts::visible()->ofType(ContentType::POST)->where($this->indexable(...))->exists();
        if ($hasPosts) {
            yield ['loc' => SiteUrl::to('/'.EntryUrl::BLOG_PREFIX), 'lastmod' => null];
        }

        // The archive of each custom content type that has one and an indexable entry (task 3.2).
        foreach (app(ContentTypeRegistry::class)->all() as $type) {
            $archive = $type->isBuiltIn() ? null : $type->archivePath();
            if ($archive !== null && ListPublishedPosts::visible()->ofType($type)->where($this->indexable(...))->exists()) {
                yield ['loc' => SiteUrl::to($archive), 'lastmod' => null];
            }
        }

        $entries = ListPublishedPosts::visible()
            ->where($this->indexable(...))
            ->select(['id', 'type', 'locale', 'slug', 'updated_at']);
        foreach ($entries->lazyById(1000) as $entry) {
            $path = EntryUrl::path($entry);
            if ($path === SiteUrl::path('/')) {
                continue; // The front page is the home page, already listed.
            }
            yield ['loc' => url($path), 'lastmod' => $entry->updated_at];
        }

        $terms = Term::query()
            ->whereHas('taxonomy', fn (Builder $query) => $query->whereIn('key', Taxonomy::BUILT_IN))
            ->whereHas('entries', fn (Builder $query) => $query
                ->published()->where('locale', app()->getLocale())->where($this->indexable(...)))
            ->where(fn (Builder $query) => $this->termIndexable($query))
            ->with('taxonomy:id,key')
            // The slugs in this language, loaded with each batch.
            ->with(['translations' => fn (Relation $query) => $query->where('locale', app()->getLocale())])
            ->select(['id', 'taxonomy_id', 'slug']);
        foreach ($terms->lazyById(1000) as $term) {
            $term->slug = $term->translations->first()->slug ?? $term->slug;
            yield ['loc' => TermTrail::url($term, $term->taxonomy->key), 'lastmod' => null];
        }
    }

    /**
     * Not marked `noindex` in the entry's SEO settings.
     *
     * @param  Builder<Entry>  $query
     */
    private function indexable(Builder $query): void
    {
        $query->whereDoesntHave('seo', fn (Builder $seo) => $seo->where('robots', 'like', 'noindex%'));
    }

    /**
     * @param  Builder<Term>  $query
     */
    private function termIndexable(Builder $query): void
    {
        $query->whereDoesntHave('seo', fn (Builder $seo) => $seo->where('robots', 'like', 'noindex%'));
    }

    /**
     * Opens a temporary chunk file with its XML header.
     *
     * @param  array<string, string>  $written  temporary path => final path, extended here
     * @return resource
     */
    private function open(string $directory, int $chunk, array &$written)
    {
        $final = $directory.DIRECTORY_SEPARATOR."sitemap-{$chunk}.xml";
        $temporary = $final.'.tmp';
        $handle = fopen($temporary, 'wb');
        if ($handle === false) {
            throw new RuntimeException("The sitemap file {$temporary} cannot be written.");
        }
        $written[$temporary] = $final;
        fwrite($handle, '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n");

        return $handle;
    }

    /**
     * @param  resource|null  $handle
     *
     * @param-out null  $handle
     */
    private function close(&$handle): void
    {
        if ($handle !== null) {
            fwrite($handle, '</urlset>'."\n");
            fclose($handle);
            $handle = null;
        }
    }

    /**
     * Moves the chunks into place, then writes the index and removes chunks that are no longer used.
     *
     * @param  array<string, string>  $written
     */
    private function publish(string $directory, array $written, Carbon $lastmod): void
    {
        $index = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($written as $temporary => $final) {
            if (! rename($temporary, $final)) {
                throw new RuntimeException("The sitemap file {$final} cannot be replaced.");
            }
            $index .= '<sitemap><loc>'.self::escape(url('/'.basename($final))).'</loc><lastmod>'.$lastmod->toAtomString()."</lastmod></sitemap>\n";
        }
        $index .= '</sitemapindex>'."\n";

        $target = $directory.DIRECTORY_SEPARATOR.self::INDEX;
        file_put_contents($target.'.tmp', $index);
        if (! rename($target.'.tmp', $target)) {
            throw new RuntimeException("The sitemap index {$target} cannot be replaced.");
        }

        $kept = array_map('basename', array_values($written));
        foreach (glob($directory.DIRECTORY_SEPARATOR.'sitemap-*.xml') ?: [] as $file) {
            if (! in_array(basename($file), $kept, true)) {
                @unlink($file);
            }
        }
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
