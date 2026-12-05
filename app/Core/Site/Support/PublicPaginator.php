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
 */
final class PublicPaginator
{
    /**
     * @param  Builder<Entry>  $query
     * @return LengthAwarePaginator<int, Entry>
     */
    public static function paginate(Builder $query, int $perPage, int $page): LengthAwarePaginator
    {
        $paginator = $query->paginate($perPage, ['*'], 'page', $page)->withQueryString();

        if ($page > 1 && $page > $paginator->lastPage()) {
            throw new NotFoundHttpException;
        }

        return $paginator;
    }
}
