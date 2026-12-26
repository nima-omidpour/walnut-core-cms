<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryUrl;
use App\Core\I18n\SiteUrl;
use App\Core\Site\Support\PublicFormat;
use App\Core\Site\View\EntryCard;

/**
 * Turns a page of entries into {@see EntryCard}s. Featured images are loaded in one query for
 * the whole page; authors must already be loaded (`with('author')`).
 */
final class MakeEntryCards
{
    public function __construct(private readonly MediaResolver $media) {}

    /**
     * @param  iterable<Entry>  $entries
     * @return list<EntryCard>
     */
    public function handle(iterable $entries): array
    {
        $entries = is_array($entries) ? array_values($entries) : iterator_to_array($entries, false);

        $ids = [];
        foreach ($entries as $entry) {
            $id = self::featuredImageId($entry);
            if ($id !== null) {
                $ids[] = $id;
            }
        }
        $images = $this->media->images($ids);

        $cards = [];
        foreach ($entries as $entry) {
            $imageId = self::featuredImageId($entry);
            // Posts and other dated types show their date and author; pages and the like do not.
            $isPost = $entry->contentType()->dated;
            $author = $isPost && $entry->relationLoaded('author') ? $entry->author : null;

            $cards[] = new EntryCard(
                title: $entry->title,
                url: EntryUrl::url($entry),
                excerpt: $entry->excerpt !== null && trim($entry->excerpt) !== '' ? $entry->excerpt : null,
                date: $isPost && $entry->published_at !== null ? PublicFormat::date($entry->published_at) : null,
                datetime: $isPost && $entry->published_at !== null ? PublicFormat::iso($entry->published_at) : null,
                authorName: $author?->name,
                authorUrl: $author !== null ? SiteUrl::to('/author/'.$author->id) : null,
                image: $imageId !== null ? ($images[$imageId] ?? null) : null,
                type: $entry->type,
            );
        }

        return $cards;
    }

    /** The media id in `fields.featured_image`, if any. */
    public static function featuredImageId(Entry $entry): ?int
    {
        $id = $entry->fields['featured_image'] ?? null;

        return is_int($id) && $id > 0 ? $id : null;
    }
}
