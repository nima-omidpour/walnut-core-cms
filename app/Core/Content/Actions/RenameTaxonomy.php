<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Taxonomy;

/**
 * Renames a taxonomy, built-in ones included. The name is the only thing that changes after a
 * taxonomy is created (CreateTaxonomy).
 */
final class RenameTaxonomy
{
    public function handle(Taxonomy $taxonomy, string $name): Taxonomy
    {
        $taxonomy->name = $name;
        $taxonomy->save();

        return $taxonomy;
    }
}
