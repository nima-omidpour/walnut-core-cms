<?php

declare(strict_types=1);

namespace App\Core\Navigation\Data;

use App\Core\I18n\Locale;
use App\Core\Navigation\Models\Menu;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A menu in the list: its name, the theme location it fills (if any) and how many links it has. */
#[TypeScript]
final class MenuSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public Locale $locale,
        public ?string $location,
        public int $items_count,
    ) {}

    public static function fromModel(Menu $menu): self
    {
        return new self(
            id: (int) $menu->id,
            name: $menu->name,
            locale: $menu->locale,
            location: $menu->location,
            items_count: (int) ($menu->items_count ?? 0),
        );
    }
}
