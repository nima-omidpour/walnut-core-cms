<?php

declare(strict_types=1);

namespace App\Core\Api\Support;

/**
 * Rules for the items of a list, left out when the list is longer than it may be.
 *
 * Laravel checks `ids.*` for every item even when `ids` has already failed `max`, and some of
 * those checks cost a query each or grow with the square of the list (`distinct`). The list's own
 * `max` rule refuses the request; without the item rules it does so at once.
 */
final class ItemRules
{
    /**
     * @param  mixed  $list  the submitted value
     * @param  int  $max  the same number as the list's `max` rule
     * @param  array<string, list<mixed>>  $rules  such as `['ids.*' => ['integer']]`
     * @return array<string, list<mixed>>
     */
    public static function upTo(mixed $list, int $max, array $rules): array
    {
        return is_array($list) && count($list) <= $max ? $rules : [];
    }
}
