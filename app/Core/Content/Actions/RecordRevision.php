<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\Revision;
use App\Core\Seo\Models\SeoMeta;
use App\Models\User;

/**
 * Takes a snapshot of an entry after a save (task 3.1) and keeps only the newest
 * `walnut.content.revisions_keep` per entry. A save that left the entry as the newest revision
 * already holds it records nothing. Call it inside the save's transaction, on the locked entry.
 *
 * The snapshot is built from a fixed list of what an editor can change: title, slug, excerpt,
 * blocks, custom fields, template, term ids and the SEO fields. Status, dates, author and parent
 * are not in it, so restoring never publishes, unpublishes or moves an entry. Nothing secret
 * is copied: only those fields are read, never the whole row (docs/03).
 */
final class RecordRevision
{
    /**
     * @return Revision|null the new revision, or null when nothing changed since the last one
     */
    public function handle(Entry $entry, ?User $actor): ?Revision
    {
        $snapshot = $this->snapshot($entry);

        $latest = Revision::query()->where('entry_id', $entry->id)->latest('id')->first();
        if ($latest !== null && self::canonical($latest->snapshot) === self::canonical($snapshot)) {
            return null;
        }

        $revision = Revision::query()->create([
            'entry_id' => $entry->id,
            'user_id' => $actor?->id,
            'snapshot' => $snapshot,
            'created_at' => now(),
        ]);

        $this->prune($entry);

        return $revision;
    }

    /**
     * How many revisions are kept per entry (at least 1).
     */
    public static function keep(): int
    {
        return max(1, (int) config('walnut.content.revisions_keep', 20));
    }

    /**
     * @return array{title: string, slug: string, excerpt: string|null, content: list<mixed>, fields: array<string, mixed>|null, template: string|null, terms: list<int>, seo: array{title: string|null, description: string|null, canonical: string|null, robots: string|null, og_image_id: int|null}}
     */
    private function snapshot(Entry $entry): array
    {
        // Read again: SaveSeoMeta may have just created or deleted the row, and `terms` was synced.
        $seo = SeoMeta::query()
            ->where('seoable_type', $entry->getMorphClass())
            ->where('seoable_id', $entry->id)
            ->first();

        /** @var list<int> $terms */
        $terms = array_map('intval', $entry->terms()->orderBy('terms.id')->pluck('terms.id')->all());

        return [
            'title' => $entry->title,
            'slug' => $entry->slug,
            'excerpt' => $entry->excerpt,
            'content' => $entry->content ?? [],
            'fields' => $entry->fields,
            'template' => $entry->template,
            'terms' => $terms,
            'seo' => [
                'title' => $seo?->title,
                'description' => $seo?->description,
                'canonical' => $seo?->canonical,
                'robots' => $seo?->robots,
                'og_image_id' => $seo?->og_image_id,
            ],
        ];
    }

    private function prune(Entry $entry): void
    {
        $old = Revision::query()
            ->where('entry_id', $entry->id)
            ->orderByDesc('id')
            ->skip(self::keep())
            ->take(PHP_INT_MAX)
            ->pluck('id');

        if ($old->isNotEmpty()) {
            Revision::query()->whereIn('id', $old->all())->delete();
        }
    }

    /**
     * The snapshot as JSON with the keys of every object sorted: MySQL stores JSON with its own
     * key order, so two equal snapshots must not be compared as they came back.
     *
     * @param  array<mixed>  $snapshot
     */
    private static function canonical(array $snapshot): string
    {
        return (string) json_encode(self::sorted($snapshot), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map(self::sorted(...), $value);
        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
