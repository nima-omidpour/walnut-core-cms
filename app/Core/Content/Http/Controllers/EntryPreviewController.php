<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Controllers;

use App\Core\Content\Actions\BuildEntryPreview;
use App\Core\Content\Models\Entry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * GET /preview/entries/{entry}: an entry as the public site would show it, whatever its status
 * (docs/07). The route checks the signature and expiry (`signed:relative`) and the session
 * (`auth`); here the link must belong to the signed-in user, who must still be allowed to view
 * the entry. The page is never indexed, cached or sent as a referrer.
 */
final class EntryPreviewController
{
    /** Response headers of every preview. */
    public const HEADERS = [
        'Cache-Control' => 'no-store, private, max-age=0',
        'X-Robots-Tag' => 'noindex, nofollow',
        // The URL carries the signature: never pass it on to embedded or linked sites.
        'Referrer-Policy' => 'no-referrer',
    ];

    public function __invoke(Request $request, Entry $entry, BuildEntryPreview $preview): Response
    {
        $viewer = $request->user();

        abort_unless(
            $viewer instanceof User && (string) $viewer->getKey() === (string) $request->query('user'),
            403,
        );
        Gate::forUser($viewer)->authorize('view', $entry);

        // As its public page: direction, digits, dates and theme texts of its language.
        app()->setLocale($entry->locale->value);

        return response()->view('theme::entry', [...$preview->handle($entry, $viewer), 'preview' => true], 200, self::HEADERS);
    }
}
