<?php

declare(strict_types=1);

namespace App\Core\Redirects\Listeners;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Events\TermUpdated;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Support\EntryUrl;
use App\Core\I18n\SiteUrl;
use App\Core\Redirects\Actions\AddSlugRedirect;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Changing a slug moves a public address; the old one gets a 301 to the new one (docs/07). Only
 * published entries (drafts never had a public address) and built-in categories and tags (the
 * only taxonomies with public archives).
 */
final class RedirectChangedSlugs
{
    public function __construct(private readonly AddSlugRedirect $redirects) {}

    public function entry(EntryUpdated $event): void
    {
        $entry = $event->entry;
        if ($event->previousSlug === null || $entry->status !== EntryStatus::Published || $entry->trashed()) {
            return;
        }

        // Redirect paths are stored decoded (docs/03).
        $old = SiteUrl::path($entry->contentType()->decodedPath($event->previousSlug), $entry->locale);

        $this->redirects->handle($old, EntryUrl::path($entry), $this->mayReplace());
    }

    /** Whoever changed the slug may manage redirects, or it was system code. */
    private function mayReplace(): bool
    {
        $actor = Auth::user();

        return ! $actor instanceof User || $actor->checkPermissionTo('redirects.manage');
    }

    public function term(TermUpdated $event): void
    {
        $term = $event->term;
        $key = $term->taxonomy->key;
        if ($event->previousSlug === null || ! in_array($key, Taxonomy::BUILT_IN, true)) {
            return;
        }

        $this->redirects->handle('/'.$key.'/'.$event->previousSlug, '/'.$key.'/'.$term->slug, $this->mayReplace());
    }
}
