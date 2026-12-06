<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Api\Exceptions\EditConflict;
use App\Core\Api\Support\OptimisticLock;
use App\Core\Content\Events\EntryUpdated;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Exceptions\RestrictedBlocksDenied;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Core\Content\Support\ContentActivity;
use App\Core\Content\Support\EntryHierarchy;
use App\Core\Content\Support\EntryLock;
use App\Core\Content\Support\EntryTerms;
use App\Core\Seo\Actions\SaveSeoMeta;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Changes an entry's content and settings. Only the given fields change; type, language and
 * status cannot be changed here (status has its own actions). A new title does not change the
 * slug, so a published URL never moves by accident; send `slug` to change it (an empty slug
 * makes a new one from the title).
 *
 * A save also takes a revision (task 3.1, {@see RecordRevision}), even when nothing changed since
 * the editor's last autosave. An autosave into a draft passes `$revision = false`: it runs every
 * 30 seconds and is not a save the editor chose.
 */
final class UpdateEntry
{
    private const SLUG_ATTEMPTS = 3;

    public function __construct(
        private readonly GenerateEntrySlug $slugs,
        private readonly EntryHierarchy $hierarchy,
        private readonly EntryLock $lock,
        private readonly PrepareEntryContent $content,
        private readonly SaveSeoMeta $seo,
        private readonly RecordRevision $revisions,
        private readonly PrepareEntryFields $fields,
        private readonly EntryTerms $terms,
    ) {}

    /**
     * @param  array{title?: string, slug?: string|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}, updated_at?: string|null}  $data  validated input (terms: term ids, replacing the current ones)
     *
     * @throws InvalidEntryTransition when the entry is in the trash
     * @throws EditConflict when updated_at is given and someone saved since
     * @throws ValidationException when the parent, a field, a term, the template or the blocks are not valid
     */
    public function handle(Entry $entry, array $data, ?User $actor = null, bool $revision = true): Entry
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->lock->change($entry, fn (Entry $locked): Entry => $this->apply($locked, $data, $actor, $revision));
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::SLUG_ATTEMPTS) {
                    throw $e;
                }
            } catch (RestrictedBlocksDenied $e) {
                // Logged here, after the transaction rolled back, so the log entry is kept.
                if ($actor !== null) {
                    ContentActivity::restrictedDenied($entry, $actor, $e->blocks);
                }

                throw $e;
            }
        }
    }

    /**
     * @param  array{title?: string, slug?: string|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}, updated_at?: string|null}  $data
     */
    private function apply(Entry $entry, array $data, ?User $actor, bool $revision): Entry
    {
        if ($entry->trashed()) {
            throw InvalidEntryTransition::trashed();
        }

        OptimisticLock::check($entry, $data['updated_at'] ?? null);
        $type = $entry->contentType();

        if (array_key_exists('parent_id', $data)) {
            $this->hierarchy->assertValidParent($data['parent_id'], $type, $entry->locale, $entry);
            $entry->parent_id = $data['parent_id'];
        }
        if (array_key_exists('template', $data)) {
            $type->assertTemplate($data['template']);
        }

        foreach (['title', 'excerpt', 'template'] as $field) {
            if (array_key_exists($field, $data)) {
                $entry->{$field} = $data[$field];
            }
        }
        $restrictedChanges = [];
        if (array_key_exists('content', $data)) {
            // Checked against the stored blocks: blocks of a switched-off module are kept, and
            // restricted blocks (HTML) sent back unchanged need no permission.
            $content = $this->content->handle($data['content'] ?? [], $entry->content ?? [], $actor);
            $entry->content = $content->blocks;
            $restrictedChanges = $content->restrictedChanges;
        }
        if (array_key_exists('fields', $data)) {
            $entry->fields = $this->fields->handle($type, $data['fields']);
        }
        // A published or scheduled entry must keep its required fields filled (task 3.2).
        if (PrepareEntryFields::mustBeComplete($entry->status)) {
            $this->fields->assertComplete($type, $entry);
        }

        $previousSlug = $entry->slug;
        if (array_key_exists('slug', $data)) {
            $wanted = trim((string) $data['slug']);
            $entry->slug = $this->slugs->handle(
                $wanted !== '' ? $wanted : $entry->title,
                $type,
                $entry->locale,
                $entry->id,
            );
        }

        $termsChanged = false;
        if (array_key_exists('terms', $data)) {
            $this->terms->assertAllowed($type, $data['terms'] ?? []);
            $result = $entry->terms()->sync($data['terms'] ?? []);
            $termsChanged = $result['attached'] !== [] || $result['detached'] !== [];
        }

        $seoChanged = false;
        if (array_key_exists('seo', $data)) {
            $this->seo->handle($entry, $data['seo']);
            $seoChanged = $this->seo->changed();
        }

        // A real save supersedes the saver's autosaved copy (AutosaveEntry); others keep theirs.
        if ($actor !== null) {
            EntryAutosave::query()->where('entry_id', $entry->id)->where('user_id', $actor->id)->delete();
        }

        if (! $entry->isDirty() && ! $termsChanged && ! $seoChanged) {
            if ($revision) {
                $this->revisions->handle($entry, $actor);
            }

            return $entry;
        }

        // Saving also moves updated_at when only the terms or SEO fields changed, so a 409 check sees it.
        $entry->touch();
        ContentActivity::restrictedChanges($entry, $actor, $restrictedChanges);
        if ($revision) {
            $this->revisions->handle($entry, $actor);
        }

        $changed = array_values(array_diff(array_keys($entry->getChanges()), ['updated_at']));
        if ($termsChanged) {
            $changed[] = 'terms';
        }
        if ($seoChanged) {
            $changed[] = 'seo';
        }
        EntryUpdated::dispatch($entry, $changed, $entry->wasChanged('slug') ? $previousSlug : null);

        return $entry;
    }
}
