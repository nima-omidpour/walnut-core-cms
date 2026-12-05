<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Controllers;

use App\Core\Api\Support\Pagination;
use App\Core\Redirects\Http\Requests\ListNotFoundLogRequest;
use App\Core\Redirects\Http\Resources\NotFoundLogResource;
use App\Core\Redirects\Models\NotFoundLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/** The 404 log (docs/04). Authorised by `can:` middleware (RedirectPolicy, redirects.manage). */
final class NotFoundLogController
{
    public function index(ListNotFoundLogRequest $request): AnonymousResourceCollection
    {
        $query = QueryBuilder::for(NotFoundLog::query(), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    $text = is_array($value) ? implode(',', $value) : (string) $value;
                    $query->where('path', 'like', '%'.addcslashes(rawurldecode($text), '%_\\').'%');
                }),
            )
            ->allowedSorts('path', 'hits', 'last_seen_at')
            ->defaultSort('-hits')
            ->allowedIncludes();

        $query->getEloquentBuilder()->orderByDesc('id');

        return NotFoundLogResource::collection(Pagination::paginate($query, $request));
    }

    public function destroy(NotFoundLog $notFoundLog): Response
    {
        $notFoundLog->delete();

        return response()->noContent();
    }

    /** Empties the whole log. */
    public function clear(): Response
    {
        NotFoundLog::query()->delete();

        return response()->noContent();
    }
}
