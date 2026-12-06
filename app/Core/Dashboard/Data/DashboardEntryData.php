<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use App\Core\Content\Enums\EntryType;
use App\Core\Content\Models\Entry;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** An entry on a dashboard card. `title` is user text: escape it wherever it is shown. */
#[TypeScript]
final class DashboardEntryData extends Data
{
    public function __construct(
        public int $id,
        public EntryType $type,
        public string $title,
        /** Last edit (drafts) or publish time (scheduled), ISO 8601 in UTC. */
        public ?string $at,
    ) {}

    public static function fromModel(Entry $entry, bool $publishTime = false): self
    {
        $at = $publishTime ? $entry->published_at : $entry->updated_at;

        return new self((int) $entry->id, $entry->type, $entry->title, $at?->toIso8601String());
    }
}
