<?php

declare(strict_types=1);

namespace App\Core\Site\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The page links under a public list, for `theme::partials.pagination`: previous, numbered pages
 * around the current one (with gaps), next. Page 1 links to the address without `?page`.
 */
final class PaginationLinks
{
    /** Numbered links shown on each side of the current page. */
    private const AROUND = 2;

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{previous: string|null, next: string|null, pages: list<array{label: string, url: string|null, current: bool}>}
     */
    public static function for(LengthAwarePaginator $paginator): array
    {
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();

        $pages = [];
        $previousNumber = 0;
        foreach (range(1, max(1, $last)) as $number) {
            $near = $number === 1 || $number === $last || abs($number - $current) <= self::AROUND;
            if (! $near) {
                continue;
            }
            if ($number - $previousNumber > 1) {
                $pages[] = ['label' => '…', 'url' => null, 'current' => false];
            }
            $pages[] = [
                'label' => PublicFormat::number($number),
                'url' => self::url($paginator, $number),
                'current' => $number === $current,
            ];
            $previousNumber = $number;
        }

        return [
            'previous' => $current > 1 ? self::url($paginator, $current - 1) : null,
            'next' => $current < $last ? self::url($paginator, $current + 1) : null,
            'pages' => $last > 1 ? $pages : [],
        ];
    }

    /**
     * The address of one page of the list (also its canonical, docs/07).
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     */
    public static function url(LengthAwarePaginator $paginator, int $page): string
    {
        $url = $paginator->url($page);
        if ($page !== 1) {
            return $url;
        }

        // `?page=1` redirects to the bare address; link there directly.
        $url = (string) preg_replace('/([?&])page=1(&|$)/', '$1', $url);

        return rtrim($url, '?&');
    }
}
