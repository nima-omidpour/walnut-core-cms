<?php

declare(strict_types=1);

namespace App\Core\Content\Policies;

use App\Core\Content\Models\Entry;
use App\Models\User;

/**
 * Who may do what with entries (docs/07: an Author edits only their own entries).
 *
 * - content.view: list and read entries.
 * - content.create: create entries (the creator is the author).
 * - content.update: edit and submit one's own entries; content.update_any: anyone's.
 * - content.publish: publish, schedule and unpublish the entries one may edit.
 * - content.delete: trash and restore one's own entries; content.delete_any: anyone's.
 *   Without content.publish, a published entry comes back as a draft (RestoreEntry).
 * - content.html: add or change raw HTML blocks (full site control, docs/07; checked by
 *   PrepareEntryContent for each block, not by this policy).
 * - content.terms: manage taxonomies and their terms (TaxonomyPolicy, TermPolicy).
 *
 * Every check also runs for each entry in a bulk action.
 */
final class EntryPolicy
{
    public const PERMISSIONS = [
        'content.view',
        'content.create',
        'content.update',
        'content.update_any',
        'content.publish',
        'content.delete',
        'content.delete_any',
        'content.html',
        'content.terms',
    ];

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('content.view');
    }

    public function view(User $actor, Entry $entry): bool
    {
        return $actor->checkPermissionTo('content.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('content.create');
    }

    public function update(User $actor, Entry $entry): bool
    {
        return $actor->checkPermissionTo('content.update_any')
            || ($actor->checkPermissionTo('content.update') && $this->owns($actor, $entry));
    }

    public function publish(User $actor, Entry $entry): bool
    {
        return $actor->checkPermissionTo('content.publish')
            && ($this->owns($actor, $entry) || $actor->checkPermissionTo('content.update_any'));
    }

    public function delete(User $actor, Entry $entry): bool
    {
        return $actor->checkPermissionTo('content.delete_any')
            || ($actor->checkPermissionTo('content.delete') && $this->owns($actor, $entry));
    }

    public function restore(User $actor, Entry $entry): bool
    {
        return $this->delete($actor, $entry);
    }

    private function owns(User $actor, Entry $entry): bool
    {
        return $entry->author_id !== null && $entry->author_id === $actor->id;
    }
}
