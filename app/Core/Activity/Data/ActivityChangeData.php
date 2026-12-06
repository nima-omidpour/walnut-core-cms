<?php

declare(strict_types=1);

namespace App\Core\Activity\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One field of an entry: its value before and after, as text the screen can show as it is. */
#[TypeScript]
final class ActivityChangeData extends Data
{
    public function __construct(
        public string $field,
        public ?string $before,
        public ?string $after,
    ) {}
}
