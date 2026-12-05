<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Redirects\Models\NotFoundLog;
use App\Core\Redirects\Models\Redirect;
use App\Core\Redirects\Support\RedirectIndex;
use App\Core\Redirects\Support\RedirectPath;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Creates a redirect or changes one; on update only the given fields change. Paths are tidied
 * (RedirectPath); a duplicate, a loop or a chain longer than one hop is refused with 422
 * (docs/07). The 404 log row of the from path goes, as it now has a redirect.
 */
final class SaveRedirect
{
    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * @param  array{from_path?: string, to_path?: string, status_code?: int}  $data  validated
     *
     * @throws ValidationException
     */
    public function handle(?Redirect $redirect, array $data): Redirect
    {
        $errors = [];
        $from = array_key_exists('from_path', $data) ? RedirectPath::from($data['from_path']) : $redirect?->from_path;
        if ($from === null) {
            $errors['from_path'] = __('Enter a path of this site, such as /old-page. The home page cannot be redirected.');
        }
        $to = array_key_exists('to_path', $data) ? RedirectPath::to($data['to_path']) : $redirect?->to_path;
        if ($to === null) {
            $errors['to_path'] = __('Enter a path of this site starting with / or an address starting with http:// or https://.');
        }
        if ($from === null || $to === null) {
            throw ValidationException::withMessages($errors);
        }

        return $this->database->transaction(function () use ($redirect, $data, $from, $to): Redirect {
            $problems = RedirectIndex::around($from, RedirectPath::localKey($to))
                ->problems($from, $to, $redirect?->from_path);
            if ($problems !== []) {
                throw ValidationException::withMessages($problems);
            }

            $redirect ??= new Redirect(['status_code' => 301]);
            $redirect->from_path = $from;
            $redirect->to_path = $to;
            if (array_key_exists('status_code', $data)) {
                $redirect->status_code = $data['status_code'];
            }
            $redirect->save();

            NotFoundLog::query()->where('path', $from)->delete();

            return $redirect;
        });
    }
}
