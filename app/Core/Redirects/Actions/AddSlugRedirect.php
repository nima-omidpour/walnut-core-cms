<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Redirects\Models\NotFoundLog;
use App\Core\Redirects\Models\Redirect;
use App\Core\Redirects\Support\RedirectPath;
use Illuminate\Database\ConnectionInterface;

/**
 * A public address moved (a published entry's or a category's slug changed): a 301 from the old
 * path to the new one (docs/07). The new path is a live page again, so a redirect from it goes;
 * redirects that led to the old path now lead straight to the new one, so no chain forms.
 */
final class AddSlugRedirect
{
    public function __construct(private readonly ConnectionInterface $database) {}

    public function handle(string $oldPath, string $newPath): void
    {
        $from = RedirectPath::from($oldPath);
        $to = RedirectPath::to($newPath);
        $key = $to === null ? null : RedirectPath::localKey($to);
        if ($from === null || $to === null || $key === $from) {
            return;
        }

        $this->database->transaction(function () use ($from, $to, $key): void {
            if ($key !== null) {
                Redirect::query()->where('from_path', $key)->delete();
            }
            Redirect::query()->where('to_path', $from)->update(['to_path' => $to, 'updated_at' => now()]);

            $redirect = Redirect::query()->firstOrNew(['from_path' => $from]);
            $redirect->to_path = $to;
            $redirect->status_code = 301;
            $redirect->save();

            NotFoundLog::query()->where('path', $from)->delete();
        });
    }
}
