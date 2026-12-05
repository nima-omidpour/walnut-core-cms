<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Controllers;

use App\Core\Api\Support\Pagination;
use App\Core\Redirects\Actions\DeleteRedirects;
use App\Core\Redirects\Actions\ImportRedirects;
use App\Core\Redirects\Actions\SaveRedirect;
use App\Core\Redirects\Http\Requests\BulkRedirectsRequest;
use App\Core\Redirects\Http\Requests\ImportRedirectsRequest;
use App\Core\Redirects\Http\Requests\ListRedirectsRequest;
use App\Core\Redirects\Http\Requests\RedirectRequest;
use App\Core\Redirects\Http\Resources\RedirectResource;
use App\Core\Redirects\Models\Redirect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/** Redirects (docs/04). Authorised by the `can:` middleware on each route (RedirectPolicy). */
final class RedirectController
{
    public function index(ListRedirectsRequest $request): AnonymousResourceCollection
    {
        $query = QueryBuilder::for(Redirect::query(), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    $text = is_array($value) ? implode(',', $value) : (string) $value;
                    $term = '%'.addcslashes(rawurldecode($text), '%_\\').'%';
                    $query->where(fn (Builder $where) => $where
                        ->where('from_path', 'like', $term)
                        ->orWhere('to_path', 'like', $term));
                }),
                AllowedFilter::callback('status_code', fn (Builder $query, mixed $value) => $query->where('status_code', (int) $value)),
            )
            ->allowedSorts('from_path', 'hits', 'last_hit_at', 'created_at')
            ->defaultSort('-created_at')
            ->allowedIncludes();

        $query->getEloquentBuilder()->orderByDesc('id');

        return RedirectResource::collection(Pagination::paginate($query, $request));
    }

    public function store(RedirectRequest $request, SaveRedirect $save): JsonResponse
    {
        $redirect = $save->handle(null, $request->redirectData());

        return (new RedirectResource($redirect))->response()->setStatusCode(201);
    }

    public function update(RedirectRequest $request, Redirect $redirect, SaveRedirect $save): RedirectResource
    {
        return new RedirectResource($save->handle($redirect, $request->redirectData()));
    }

    public function destroy(Redirect $redirect, DeleteRedirects $delete): Response
    {
        $delete->handle([(int) $redirect->id]);

        return response()->noContent();
    }

    public function bulk(BulkRedirectsRequest $request, DeleteRedirects $delete): JsonResponse
    {
        return new JsonResponse(['data' => ['deleted' => $delete->handle($request->ids())]]);
    }

    public function import(ImportRedirectsRequest $request, ImportRedirects $import): JsonResponse
    {
        return new JsonResponse(['data' => $import->handle($request->csv())->toArray()]);
    }
}
