<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Redirects\Models\Redirect;

/** Deletes redirects by id; ids that do not exist are ignored. Returns how many went. */
final class DeleteRedirects
{
    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): int
    {
        return $ids === [] ? 0 : Redirect::query()->whereKey($ids)->delete();
    }
}
