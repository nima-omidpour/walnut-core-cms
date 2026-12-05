<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Http\Controllers\EntryPreviewController;
use App\Core\Content\Models\Entry;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;

/**
 * A preview link for one entry (docs/07): signed, valid for 30 minutes, and tied to the user it
 * was made for. The link is relative (same host as the admin), so it works behind a proxy or
 * CDN that rewrites the host. Opening it still needs that user's session and their permission
 * to view the entry ({@see EntryPreviewController}).
 */
final class CreateEntryPreviewLink
{
    public const MINUTES = 30;

    public const ROUTE = 'entries.preview';

    /**
     * @return array{url: string, expires_at: CarbonImmutable}
     */
    public function handle(Entry $entry, User $actor): array
    {
        $expiresAt = CarbonImmutable::now()->addMinutes(self::MINUTES);

        return [
            'url' => URL::temporarySignedRoute(
                self::ROUTE,
                $expiresAt,
                ['entry' => $entry->id, 'user' => $actor->id],
                absolute: false,
            ),
            'expires_at' => $expiresAt,
        ];
    }
}
