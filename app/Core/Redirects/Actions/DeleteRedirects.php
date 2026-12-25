<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Redirects\Models\Redirect;
use Illuminate\Database\ConnectionInterface;

/**
 * Deletes redirects by id; ids that do not exist are ignored. Each one is written to the activity
 * log with where it led, so it can be put back. Returns how many went.
 */
final class DeleteRedirects
{
    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return $this->database->transaction(function () use ($ids): int {
            $redirects = Redirect::query()->whereKey($ids)->lockForUpdate()->get();
            foreach ($redirects as $redirect) {
                ActivityLog::record(ActivityLog::REDIRECTS, 'deleted', $redirect, $redirect->from_path, ActivityLog::diff(
                    ['to_path' => $redirect->to_path, 'status_code' => $redirect->status_code],
                    [],
                ));
            }

            return Redirect::query()->whereKey($redirects->modelKeys())->delete();
        });
    }
}
