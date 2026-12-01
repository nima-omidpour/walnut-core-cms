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
