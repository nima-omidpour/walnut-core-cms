<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Data\TaxonomyData;
use App\Core\Content\Models\Taxonomy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;

/**
 * GET /taxonomies: every taxonomy with all its terms, for the editor's category and tag
 * pickers. Read-only; task 1.10 adds managing them.
 */
final class TaxonomyController
{
    public function index(): JsonResponse
    {
        $taxonomies = Taxonomy::query()
            ->with(['terms' => fn (HasMany $terms) => $terms->orderBy('name')->orderBy('id')])
            ->orderBy('id')
            ->get();

        return new JsonResponse([
            'data' => $taxonomies->map(fn (Taxonomy $taxonomy): array => TaxonomyData::fromModel($taxonomy)->toArray())->values()->all(),
        ]);
    }
}
