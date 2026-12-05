<?php

declare(strict_types=1);

namespace App\Core\Redirects\Listeners;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Enums\EntryType;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Events\TermUpdated;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Support\EntryUrl;
use App\Core\Redirects\Actions\AddSlugRedirect;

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

        $old = $entry->type === EntryType::Post
            ? '/'.EntryUrl::BLOG_PREFIX.'/'.$event->previousSlug
            : '/'.$event->previousSlug;

        $this->redirects->handle($old, EntryUrl::path($entry));
    }

    public function term(TermUpdated $event): void
    {
        $term = $event->term;
        $key = $term->taxonomy->key;
        if ($event->previousSlug === null || ! in_array($key, Taxonomy::BUILT_IN, true)) {
            return;
        }

        $this->redirects->handle('/'.$key.'/'.$event->previousSlug, '/'.$key.'/'.$term->slug);
    }
}
