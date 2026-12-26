<?php

declare(strict_types=1);

namespace App\Core\Site\Support;

use App\Core\Content\Models\Term;
use App\Core\Content\Support\LocalizedTerms;
use App\Core\I18n\SiteUrl;

/**
 * Public addresses of category and tag archives (`/category/{slug}`, `/tag/{slug}`, where the
 * prefix is the built-in taxonomy key), and the parent categories shown in breadcrumbs.
 * Custom taxonomies have no public archive yet.
 */
final class TermTrail
{
    /** Stops the walk up the term tree if the data is broken. */
    private const MAX_ANCESTORS = 10;

    /** In the language of the page, for a term already localized ({@see LocalizedTerms}). */
    public static function url(Term $term, string $taxonomyKey): string
    {
        return SiteUrl::to('/'.$taxonomyKey.'/'.rawurlencode($term->slug));
    }

    /**
     * The term's parents, from the top down.
     *
     * @return list<Term>
     */
    public static function ancestors(Term $term): array
    {
        $ancestors = [];
        $parentId = $term->parent_id;
        for ($depth = 0; $parentId !== null && $depth < self::MAX_ANCESTORS; $depth++) {
            $parent = Term::query()->whereKey($parentId)->first(['id', 'parent_id', 'name', 'slug']);
            if ($parent === null) {
                break;
            }
            $ancestors[] = $parent;
            $parentId = $parent->parent_id;
        }

        LocalizedTerms::apply($ancestors);

        return array_reverse($ancestors);
    }
}
