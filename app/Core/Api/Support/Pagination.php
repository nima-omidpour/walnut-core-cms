<?php

declare(strict_types=1);

namespace App\Core\Api\Support;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * `?page[number]=2&page[size]=25` (docs/04). Size defaults to 25 and is capped at 100.
 */
final class Pagination
{
    public const DEFAULT_SIZE = 25;

    public const MAX_SIZE = 100;

    /**
     * Validation rules for the page parameters.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'page' => ['sometimes', 'array'],
            'page.number' => ['sometimes', 'integer', 'min:1'],
            'page.size' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_SIZE],
        ];
    }

    /**
     * A stable order for equal values, so pages never overlap: the id last, in the same
     * direction as the first sort. Mixed directions (`updated_at desc, id asc`) stop MySQL from
     * reading the order from an index on the sort column (whose entries end with the id), and
     * every page then sorts the whole table (task 2.4).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  QueryBuilder<TModel>  $query
     */
    public static function orderByIdLikeSort(QueryBuilder $query, Request $request, string $defaultSort): void
    {
        $sort = $request->query('sort');
        $first = is_string($sort) && $sort !== '' ? explode(',', $sort)[0] : $defaultSort;

        $query->getEloquentBuilder()->orderBy('id', str_starts_with($first, '-') ? 'desc' : 'asc');
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder|QueryBuilder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public static function paginate(Builder|QueryBuilder $query, Request $request): LengthAwarePaginator
    {
        $size = min(self::MAX_SIZE, max(1, (int) $request->input('page.size', self::DEFAULT_SIZE)));
        $number = max(1, (int) $request->input('page.number', 1));

        /** @var LengthAwarePaginator<int, TModel> $paginator */
        $paginator = $query->paginate(perPage: $size, columns: ['*'], pageName: 'page', page: $number);

        return $paginator;
    }
}
