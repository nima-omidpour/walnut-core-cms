<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\CreateTerm;
use App\Core\Content\Actions\DeleteTerm;
use App\Core\Content\Actions\ReorderTerms;
use App\Core\Content\Actions\UpdateTerm;
use App\Core\Content\Data\TermData;
use App\Core\Content\Http\Requests\ReorderTermsRequest;
use App\Core\Content\Http\Requests\TermRequest;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\I18n\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Terms of a taxonomy (task 1.10): read one with its SEO fields, add, change, delete, and save
 * the order after a drag and drop. Authorised by the `can:` middleware on each route.
 */
final class TermController
{
    public function show(Term $term): JsonResponse
    {
        return new JsonResponse(['data' => TermData::fromModel($term)->toArray()]);
    }

    public function store(TermRequest $request, Taxonomy $taxonomy, CreateTerm $create): JsonResponse
    {
        /** @var array{name: string, slug?: string|null, description?: string|null, parent_id?: int|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null}, translations?: list<array{locale: Locale, name: string|null, slug?: string|null, description?: string|null}>} $data */
        $data = $request->termData();

        return new JsonResponse(['data' => TermData::fromModel($create->handle($taxonomy, $data))->toArray()], 201);
    }

    public function update(TermRequest $request, Term $term, UpdateTerm $update): JsonResponse
    {
        return new JsonResponse(['data' => TermData::fromModel($update->handle($term, $request->termData()))->toArray()]);
    }

    public function destroy(Term $term, DeleteTerm $delete): Response
    {
        $delete->handle($term);

        return response()->noContent();
    }

    public function reorder(ReorderTermsRequest $request, Taxonomy $taxonomy, ReorderTerms $reorder): Response
    {
        $reorder->handle($taxonomy, $request->items());

        return response()->noContent();
    }
}
