<?php

declare(strict_types=1);

namespace App\Core\Navigation\Data;

use App\Core\I18n\Locale;
use App\Core\Navigation\Models\Menu;
use App\Core\Navigation\Models\MenuItem;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A menu with every item, flat, siblings in order; the admin builds the tree from parent_id. */
#[TypeScript]
final class MenuData extends Data
{
    /**
     * @param  list<MenuItemData>  $items
     */
    public function __construct(
        public int $id,
        public string $name,
        public Locale $locale,
        public ?string $location,
        public array $items,
    ) {}

    public static function fromModel(Menu $menu): self
    {
        $menu->loadMissing('items.linkable');

        return new self(
            id: (int) $menu->id,
            name: $menu->name,
            locale: $menu->locale,
            location: $menu->location,
            items: $menu->items->map(fn (MenuItem $item) => MenuItemData::fromModel($item))->values()->all(),
        );
    }
}
