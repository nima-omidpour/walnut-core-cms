<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Redirects\Models\Redirect;
use App\Core\Redirects\Support\RedirectPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The redirect for a public GET or HEAD request that found nothing, if one is saved for its
 * path; counts the hit. Called by the 404 page before it renders (NotFoundPage).
 */
final class FollowRedirect
{
    public function handle(Request $request): ?RedirectResponse
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return null;
        }
        $path = RedirectPath::ofRequest($request);
        if ($path === null) {
            return null;
        }

        $redirect = Redirect::query()->where('from_path', $path)->first(['id', 'to_path', 'status_code']);
        if ($redirect === null) {
            return null;
        }

        Redirect::query()->whereKey($redirect->id)->incrementEach(['hits' => 1], ['last_hit_at' => now()]);

        return new RedirectResponse(
            RedirectPath::location($redirect->to_path, (string) $request->getQueryString()),
            $redirect->status_code,
        );
    }
}
