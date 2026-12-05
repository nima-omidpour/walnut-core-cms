<?php

declare(strict_types=1);

namespace App\Core\Settings\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One choice of a `select` setting: the stored value and the text shown for it. */
#[TypeScript]
final class SettingOptionData extends Data
{
    public function __construct(
        public int|string $value,
        public string $label,
    ) {}
}
