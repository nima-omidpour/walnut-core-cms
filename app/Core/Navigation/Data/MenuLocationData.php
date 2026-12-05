<?php

declare(strict_types=1);

namespace App\Core\Navigation\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A menu location of the active theme (`primary`, `footer`, ...) and the menu that fills it. */
#[TypeScript]
final class MenuLocationData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public ?int $menu_id,
    ) {}
}
