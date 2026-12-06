<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Api\Exceptions\EditConflict;
use App\Core\Api\Support\OptimisticLock;
use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Exceptions\InvalidEntryTransition;
use App\Core\Content\Exceptions\RestrictedBlocksDenied;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Core\Content\Support\ContentActivity;
use App\Core\Content\Support\EntryLock;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * The editor's autosave (every 30 seconds, task 1.8). A draft or an entry waiting for review is
 * saved directly ({@see UpdateEntry}), so autosave is an ordinary save. A published or
 * scheduled entry is left alone: the edits go to the user's own copy ({@see EntryAutosave}),
 * which the preview shows and the editor offers to restore, so half-finished work never goes
 * live. The copy is checked like a save (blocks, restricted blocks, 409 on a stale
 * `updated_at`). It holds title, slug, excerpt, content, fields, terms and the SEO fields;
 * nothing else.
 */
final class AutosaveEntry
{
    public function __construct(
        private readonly UpdateEntry $update,
        private readonly PrepareEntryContent $content,
        private readonly EntryLock $lock,
    ) {}

    /**
     * @param  array{title?: string, slug?: string|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}, updated_at?: string|null}  $data  validated input
     * @return Entry|EntryAutosave the saved entry, or the user's copy
     *
     * @throws InvalidEntryTransition when the entry is in the trash
     * @throws EditConflict when updated_at is given and someone saved since
     * @throws ValidationException when the blocks are not valid
     */
    public function handle(Entry $entry, array $data, User $actor): Entry|EntryAutosave
    {
        if ($entry->trashed()) {
            throw InvalidEntryTransition::trashed();
        }
        if (self::savesIntoEntry($entry)) {
            return $this->update->handle($entry, $data, $actor, revision: false);
        }

        try {
            $copy = $this->lock->change($entry, function (Entry $locked) use ($data, $actor): ?EntryAutosave {
                if ($locked->trashed()) {
                    throw InvalidEntryTransition::trashed();
                }
                // Unpublished since it was loaded: save it like a draft (below).
                if (self::savesIntoEntry($locked)) {
                    return null;
                }
                OptimisticLock::check($locked, $data['updated_at'] ?? null);

                return $this->saveCopy($locked, $data, $actor);
            });
        } catch (RestrictedBlocksDenied $e) {
            ContentActivity::restrictedDenied($entry, $actor, $e->blocks);

            throw $e;
        }

        return $copy ?? $this->update->handle($entry, $data, $actor, revision: false);
    }

    /** Drafts and entries waiting for review are not public, so they autosave into the entry. */
    public static function savesIntoEntry(Entry $entry): bool
    {
        return in_array($entry->status, [EntryStatus::Draft, EntryStatus::Pending], true);
    }

    /**
     * The live entry's SEO fields, as an autosaved copy holds them.
     *
     * @return array{title: string|null, description: string|null, canonical: string|null, robots: string|null, og_image_id: int|null}
     */
    private static function storedSeo(Entry $entry): array
    {
        $seo = $entry->seo;

        return [
            'title' => $seo?->title,
            'description' => $seo?->description,
            'canonical' => $seo?->canonical,
            'robots' => $seo?->robots,
            'og_image_id' => $seo?->og_image_id,
        ];
    }

    /**
     * @param  array{title?: string, slug?: string|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, terms?: list<int>|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}}  $data
     */
    private function saveCopy(Entry $entry, array $data, User $actor): EntryAutosave
    {
        $existing = EntryAutosave::findFor($entry, $actor);
        $stored = $entry->content ?? [];

        // Checked against the live entry's blocks, which a later save will be checked against too.
        $content = array_key_exists('content', $data)
            ? $this->content->handle($data['content'] ?? [], $stored, $actor)->blocks
            : ($existing->content ?? $stored);

        if (array_key_exists('slug', $data)) {
            $slug = trim((string) $data['slug']);
            $slug = $slug === '' ? null : $slug;
        } else {
            $slug = $existing !== null ? $existing->slug : $entry->slug;
        }

        $terms = array_key_exists('terms', $data)
            ? ($data['terms'] ?? [])
            : ($existing->terms ?? array_map('intval', $entry->terms()->pluck('terms.id')->all()));

        $copy = EntryAutosave::query()->updateOrCreate(
            ['entry_id' => $entry->id, 'user_id' => $actor->id],
            [
                'title' => $data['title'] ?? $existing->title ?? $entry->title,
                'slug' => $slug,
                'excerpt' => array_key_exists('excerpt', $data) ? $data['excerpt'] : ($existing !== null ? $existing->excerpt : $entry->excerpt),
                'content' => $content,
                'fields' => array_key_exists('fields', $data) ? $data['fields'] : ($existing !== null ? $existing->fields : $entry->fields),
                'terms' => array_values($terms),
                'seo' => array_key_exists('seo', $data)
                    ? $data['seo']
                    : ($existing !== null ? $existing->seo : self::storedSeo($entry)),
            ],
        );

        // Sent again unchanged: still record when it was last saved.
        // (The SEO fields are kept as sent; SaveSeoMeta tidies them when the entry is saved.)
        if (! $copy->wasRecentlyCreated && ! $copy->wasChanged()) {
            $copy->touch();
        }

        return $copy;
    }
}
