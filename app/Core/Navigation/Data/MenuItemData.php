<?php

declare(strict_types=1);

namespace App\Core\Navigation\Data;

use App\Core\Content\Models\Entry;
use App\Core\Navigation\Enums\MenuLinkType;
use App\Core\Navigation\Models\MenuItem;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One link of a menu. `entry` is set for entry links (null when the entry was deleted for
 * good); `url` for URL links.
 */
#[TypeScript]
final class MenuItemData extends Data
{
    public function __construct(
        public int $id,
        public ?int $parent_id,
        public int $position,
        public string $label,
        public MenuLinkType $type,
        public ?MenuEntryData $entry,
        public ?string $url,
        public bool $new_tab,
    ) {}

    public static function fromModel(MenuItem $item): self
    {
        $isEntry = $item->linkable_type !== null;
        $linked = $isEntry ? $item->linkable : null;

        return new self(
            id: (int) $item->id,
            parent_id: $item->parent_id,
            position: $item->position,
            label: $item->label,
            type: $isEntry ? MenuLinkType::Entry : MenuLinkType::Url,
            entry: $linked instanceof Entry ? MenuEntryData::fromModel($linked) : null,
            url: $isEntry ? null : $item->url,
            new_tab: $item->new_tab,
        );
    }
}
