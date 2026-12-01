<?php

declare(strict_types=1);

namespace App\Core\Api\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * A page of resources in the admin API shape (docs/04):
 *
 *     {
 *         "data": [...],
 *         "meta": { "current_page": 2, "per_page": 25, "total": 140, "last_page": 6 },
 *         "links": { "prev": "...?page[number]=1&page[size]=25", "next": "...?page[number]=3&page[size]=25" }
 *     }
 *
 * The links keep the request's filters and sort.
 */
final class ApiResourceCollection extends AnonymousResourceCollection
{
    /**
     * @param  array<string, mixed>  $paginated
     * @param  array<string, mixed>  $default
     * @return array{meta: array{current_page: int, per_page: int, total: int, last_page: int}, links: array{prev: string|null, next: string|null}}
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        $page = (int) $paginated['current_page'];
        $lastPage = max(1, (int) $paginated['last_page']);

        return [
            'meta' => [
                'current_page' => $page,
                'per_page' => (int) $paginated['per_page'],
                'total' => (int) $paginated['total'],
                'last_page' => $lastPage,
            ],
            'links' => [
                'prev' => $page > 1 ? self::pageUrl($request, $page - 1) : null,
                'next' => $page < $lastPage ? self::pageUrl($request, $page + 1) : null,
            ],
        ];
    }

    private static function pageUrl(Request $request, int $page): string
    {
        $query = $request->query();
        $current = is_array($query['page'] ?? null) ? $query['page'] : [];
        $query['page'] = [...$current, 'number' => $page];

        return $request->url().'?'.http_build_query($query);
    }
}
