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
 *
 * Someone who may not manage redirects (an Author) only moves their own address: a redirect that
 * leads elsewhere stays, and sleeps while a live page has its address.
 */
final class AddSlugRedirect
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly DeleteRedirects $delete,
    ) {}

    /**
     * @param  bool  $mayReplace  whether other people's redirects on the two addresses may go
     */
    public function handle(string $oldPath, string $newPath, bool $mayReplace = true): void
    {
        $from = RedirectPath::from($oldPath);
        $to = RedirectPath::to($newPath);
        $key = $to === null ? null : RedirectPath::localKey($to);
        if ($from === null || $to === null || $key === $from) {
            return;
        }

        $this->database->transaction(function () use ($from, $to, $key, $mayReplace): void {
            if ($key !== null) {
                $inTheWay = Redirect::query()->where('from_path', $key)->first();
                // One that leads to the old address belongs to the page that is moving.
                if ($inTheWay !== null && ($mayReplace || RedirectPath::localKey($inTheWay->to_path) === $from)) {
                    $this->delete->handle([(int) $inTheWay->id]);
                }
            }
            Redirect::query()->where('to_path', $from)->update(['to_path' => $to, 'updated_at' => now()]);

            $redirect = Redirect::query()->firstOrNew(['from_path' => $from]);
            if ($mayReplace || ! $redirect->exists) {
                $redirect->to_path = $to;
                $redirect->status_code = 301;
                $redirect->save();
            }

            NotFoundLog::query()->where('path', $from)->delete();
        });
    }
}
