<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Taxonomy;

/**
 * Creates the built-in taxonomies (categories and tags). Safe to run again: existing rows are
 * left as they are, so a renamed taxonomy keeps its name.
 */
final class SeedDefaultTaxonomies
{
    /** key => [name, hierarchical] */
    private const DEFAULTS = [
        Taxonomy::CATEGORY => ['دسته‌ها', true],
        Taxonomy::TAG => ['برچسب‌ها', false],
    ];

    public function handle(): void
    {
        foreach (self::DEFAULTS as $key => [$name, $hierarchical]) {
            Taxonomy::query()->firstOrCreate(['key' => $key], ['name' => $name, 'hierarchical' => $hierarchical]);
        }
    }
}
