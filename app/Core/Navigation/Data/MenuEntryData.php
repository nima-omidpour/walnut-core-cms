<?php

declare(strict_types=1);

namespace App\Core\Navigation\Data;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Enums\EntryType;
use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryUrl;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The entry a menu item links to, as the builder shows it. The public site leaves the link out
 * while the entry is not published or is in the trash.
 */
#[TypeScript]
final class MenuEntryData extends Data
{
    public function __construct(
        public int $id,
        public string $title,
        public EntryType $type,
        public EntryStatus $status,
        public bool $published,
        public bool $trashed,
        public string $path,
    ) {}

    public static function fromModel(Entry $entry): self
    {
        return new self(
            id: (int) $entry->id,
            title: $entry->title,
            type: $entry->type,
            status: $entry->status,
            published: $entry->isPublished(),
            trashed: $entry->trashed(),
            // For display: the readable path (links themselves use EntryUrl::path, encoded).
            path: rawurldecode(EntryUrl::path($entry)),
        );
    }
}
