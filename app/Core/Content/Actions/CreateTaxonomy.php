<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Taxonomy;

/**
 * Adds a custom taxonomy (ADR 0006). Its `key` and whether it nests are fixed from here on:
 * themes and modules refer to the key, and turning nesting off would orphan the tree.
 */
final class CreateTaxonomy
{
    /**
     * @param  array{key: string, name: string, hierarchical: bool}  $data  validated (key unique)
     */
    public function handle(array $data): Taxonomy
    {
        return Taxonomy::query()->create([
            'key' => $data['key'],
            'name' => $data['name'],
            'hierarchical' => $data['hierarchical'],
        ]);
    }
}
