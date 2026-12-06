<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use App\Core\Content\Blocks\BlockMigrator;
use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Models\ReusableBlock;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A reusable block or a page template of the content library (task 3.3). */
#[TypeScript]
final class LibraryItemData extends Data
{
    /**
     * @param  list<mixed>  $content  blocks, at their current versions (ADR 0007)
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $content,
        public ?EntryAuthorData $author,
        public ?string $created_at,
        public ?string $updated_at,
    ) {}

    /**
     * Needs `creator` loaded, so a list does not query per item.
     */
    public static function fromModel(ReusableBlock|PageTemplate $item): self
    {
        $creator = $item->creator;

        return new self(
            id: (int) $item->id,
            name: $item->name,
            content: array_values(app(BlockMigrator::class)->upgrade($item->content)),
            author: $creator === null ? null : EntryAuthorData::fromModel($creator),
            created_at: $item->created_at?->toIso8601String(),
            updated_at: $item->updated_at?->toIso8601String(),
        );
    }
}
