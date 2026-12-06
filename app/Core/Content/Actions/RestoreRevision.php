<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Api\Exceptions\EditConflict;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Exceptions\RestrictedBlocksDenied;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Revision;
use App\Core\Content\Support\ContentActivity;
use App\Core\Content\Support\EntryTerms;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Puts an earlier revision's content and settings back on the entry (task 3.1). It is an
 * ordinary save ({@see UpdateEntry}): the blocks are checked again (a user without the HTML
 * permission cannot bring back an HTML block they could not add), the restore takes a revision of
 * its own, so it can be undone the same way, and it supersedes the user's autosaved copy.
 *
 * Restored: title, excerpt, blocks, custom fields, template, terms and the SEO fields. Not
 * restored: the address (slug), parent, status and dates, so a restore never moves a public
 * URL or publishes or unpublishes anything. Terms deleted since are left out, and so are custom
 * fields the content type no longer declares.
 */
final class RestoreRevision
{
    public function __construct(
        private readonly UpdateEntry $update,
        private readonly EntryTerms $entryTerms,
    ) {}

    /**
     * @param  string|null  $updatedAt  the `updated_at` the editor loaded; a 409 follows if someone saved since
     *
     * @throws InvalidEntryTransition when the entry is in the trash
     * @throws EditConflict
     * @throws ValidationException when the revision's blocks are not valid any more
     * @throws RestrictedBlocksDenied
     */
    public function handle(Entry $entry, Revision $revision, User $actor, ?string $updatedAt = null): Entry
    {
        $snapshot = $revision->snapshot;

        // Terms deleted since, or of a taxonomy the type no longer uses, are left out.
        $terms = $this->entryTerms->allowed($entry->contentType(), array_map('intval', $snapshot['terms'] ?? []));

        /** @var array{title?: string, excerpt?: string|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, template?: string|null, terms?: list<int>|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}, updated_at?: string|null} $data */
        $data = [
            'title' => $snapshot['title'] ?? $entry->title,
            'excerpt' => $snapshot['excerpt'] ?? null,
            'content' => $snapshot['content'] ?? [],
            'fields' => $snapshot['fields'] ?? null,
            'template' => $snapshot['template'] ?? null,
            'terms' => $terms,
            'seo' => $snapshot['seo'] ?? [],
            'updated_at' => $updatedAt,
        ];

        $restored = $this->update->handle($entry, $data, $actor);

        ContentActivity::revisionRestored($restored, $actor, $revision);

        return $restored;
    }
}
