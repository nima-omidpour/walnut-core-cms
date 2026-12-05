<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\CreateTaxonomy;
use App\Core\Content\Actions\DeleteTaxonomy;
use App\Core\Content\Actions\RenameTaxonomy;
use App\Core\Content\Data\TaxonomyData;
use App\Core\Content\Http\Requests\TaxonomyRequest;
use App\Core\Content\Models\Taxonomy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Taxonomies (task 1.10). GET lists every taxonomy with all its terms in tree order (for the
 * editor's pickers and the categories screen); the rest needs `content.terms`.
 */
final class TaxonomyController
{
    public function index(): JsonResponse
    {
        $taxonomies = Taxonomy::query()
            ->with(['terms' => fn (HasMany $terms) => $terms->orderBy('position')->orderBy('name')->orderBy('id')])
            ->orderBy('id')
            ->get();

        return new JsonResponse([
            'data' => $taxonomies->map(fn (Taxonomy $taxonomy): array => TaxonomyData::fromModel($taxonomy)->toArray())->values()->all(),
        ]);
    }

    public function store(TaxonomyRequest $request, CreateTaxonomy $create): JsonResponse
    {
        $taxonomy = $create->handle([
            'key' => $request->string('key')->toString(),
            'name' => $request->string('name')->toString(),
            'hierarchical' => $request->boolean('hierarchical'),
        ]);

        return new JsonResponse(['data' => $this->data($taxonomy)], 201);
    }

    public function update(TaxonomyRequest $request, Taxonomy $taxonomy, RenameTaxonomy $rename): JsonResponse
    {
        return new JsonResponse(['data' => $this->data($rename->handle($taxonomy, $request->string('name')->toString()))]);
    }

    public function destroy(Taxonomy $taxonomy, DeleteTaxonomy $delete): Response
    {
        $delete->handle($taxonomy);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Taxonomy $taxonomy): array
    {
        $taxonomy->load(['terms' => fn (HasMany $terms) => $terms->orderBy('position')->orderBy('name')->orderBy('id')]);

        return TaxonomyData::fromModel($taxonomy)->toArray();
    }
}
