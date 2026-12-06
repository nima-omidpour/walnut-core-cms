<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** "Needs your action": one line per kind of work waiting for this user; empty when all is done. */
#[TypeScript]
final class NeedsActionCardData extends Data
{
    /**
     * @param  list<NeedsActionItemData>  $items
     */
    public function __construct(public array $items) {}
}
