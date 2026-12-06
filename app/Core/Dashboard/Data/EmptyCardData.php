<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A card with nothing to load (the quick draft form). */
#[TypeScript]
final class EmptyCardData extends Data {}
