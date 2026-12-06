<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One kind of waiting work. `kind` is `pending_post`, `pending_page` or `not_found`; the admin
 * words each kind and links it to the right screen. A module's own kinds need its own card.
 */
#[TypeScript]
final class NeedsActionItemData extends Data
{
    public function __construct(
        public string $kind,
        public int $count,
    ) {}
}
