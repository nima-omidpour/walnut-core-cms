<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Content\Models\TermTranslation;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use Illuminate\Database\Eloquent\Builder;

/**
 * Terms as a public page shows them (ADR 0020). A term is one row for every language; its
 * translations hold the name, slug and description in the others. A term without a translation
 * keeps its main name and slug. The terms are for display only: never save one after this.
 */
final class LocalizedTerms
{
    /**
     * Puts the page language's texts on the terms, in one query for all of them.
     *
     * @param  iterable<Term>  $terms
     */
    public static function apply(iterable $terms, ?Locale $locale = null): void
    {
        $locale ??= SiteLanguages::current();
        if ($locale->isDefault()) {
            return;
        }

        $byId = [];
        foreach ($terms as $term) {
            // A term loaded with several entries is a model of its own for each.
            $byId[(int) $term->id][] = $term;
        }
        if ($byId === []) {
            return;
        }

        $translations = TermTranslation::query()
            ->where('locale', $locale->value)
            ->whereIn('term_id', array_keys($byId))
            ->get();
        foreach ($translations as $translation) {
            foreach ($byId[(int) $translation->term_id] as $term) {
                self::put($term, $translation);
            }
        }
    }

    /** The term at `/{taxonomy}/{slug}` in the page's language, with that language's texts. */
    public static function find(string $taxonomyKey, string $slug): ?Term
    {
        $locale = SiteLanguages::current();
        $inTaxonomy = fn (Builder $query) => $query->where('key', $taxonomyKey);

        if (! $locale->isDefault()) {
            $translation = TermTranslation::query()
                ->where('locale', $locale->value)
                ->where('slug', $slug)
                ->whereHas('term.taxonomy', $inTaxonomy)
                ->with('term')
                ->first();
            if ($translation !== null) {
                self::put($translation->term, $translation);

                return $translation->term;
            }
        }

        return Term::query()
            ->where('slug', $slug)
            ->whereHas('taxonomy', $inTaxonomy)
            // A translated term has one address per language: its own slug there.
            ->when(! $locale->isDefault(), fn (Builder $query) => $query
                ->whereDoesntHave('translations', fn (Builder $own) => $own->where('locale', $locale->value)))
            ->first();
    }

    /**
     * The term's archive path, without language prefix, in every language: only the main one and
     * those it is translated to, since the others would repeat the main language's texts.
     *
     * @return array<string, string>
     */
    public static function paths(Term $term, string $taxonomyKey): array
    {
        if (! in_array($taxonomyKey, Taxonomy::BUILT_IN, true)) {
            return [];
        }

        $slugs = [Locale::default()->value => (string) Term::query()->whereKey($term->id)->value('slug')];
        foreach (TermTranslation::query()->where('term_id', $term->id)->get(['locale', 'slug']) as $translation) {
            $slugs[$translation->locale->value] = $translation->slug;
        }

        return array_map(fn (string $slug): string => '/'.$taxonomyKey.'/'.rawurlencode($slug), $slugs);
    }

    private static function put(Term $term, TermTranslation $translation): void
    {
        $term->name = $translation->name;
        $term->slug = $translation->slug;
        $term->description = $translation->description;
        $term->syncOriginal();
    }
}
