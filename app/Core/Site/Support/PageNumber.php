<?php

declare(strict_types=1);

namespace App\Core\Site\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The `?page=N` of a paginated public list (docs/07). Missing means page 1; `?page=1` redirects
 * (301) to the address without it, so each list page has one URL; anything that is not a whole
 * number from 2 up is a 404. Pages past the end are refused by {@see PublicPaginator}.
 */
final class PageNumber
{
    private const MAX = 100000;

    private const READ = 'walnut.page_number_read';

    public static function from(Request $request): int
    {
        $request->attributes->set(self::READ, true);
        $raw = $request->query('page');

        if ($raw === null) {
            return 1;
        }

        if (! is_string($raw) || preg_match('/^[1-9][0-9]{0,5}$/', $raw) !== 1 || (int) $raw > self::MAX) {
            throw new NotFoundHttpException;
        }

        if ($raw === '1') {
            $query = $request->query();
            unset($query['page']);
            $target = url($request->path()).($query === [] ? '' : '?'.http_build_query($query));

            throw new HttpResponseException(redirect($target, 301));
        }

        return (int) $raw;
    }

    /** Whether the page being answered is a list that uses `?page=`. */
    public static function wasRead(Request $request): bool
    {
        return $request->attributes->get(self::READ) === true;
    }
}
