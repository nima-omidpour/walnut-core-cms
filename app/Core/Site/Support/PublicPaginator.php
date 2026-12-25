<?php

declare(strict_types=1);

namespace App\Core\Site\Support;

use App\Core\Content\Models\Entry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Paginates a public list. A page past the last one is a 404 (docs/07); page 1 of an empty list
 * is a normal page that says there is nothing yet.
 *
 * Page links start with APP_URL and carry only the parameters given here. List pages are cached
 * for every visitor, so nothing of one request (its Host header, a `utm_source`) may be in them.
 */
final class PublicPaginator
{
    /**
     * @param  Builder<Entry>  $query
     * @param  array<string, string>  $parameters  added to every page link, such as the search text
     * @return LengthAwarePaginator<int, Entry>
     */
    public static function paginate(Builder $query, int $perPage, int $page, array $parameters = []): LengthAwarePaginator
    {
        $paginator = $query->paginate($perPage, ['*'], 'page', $page)->withPath(self::path())->appends($parameters);

        if ($page > 1 && $page > $paginator->lastPage()) {
            throw new NotFoundHttpException;
        }

        return $paginator;
    }

    /** The address of the list being shown, without its query. */
    public static function path(): string
    {
        return url(request()->path());
    }
}
