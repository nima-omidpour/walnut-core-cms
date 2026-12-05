<?php

declare(strict_types=1);

namespace App\Core\Media\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Who uploaded a file: enough to show it and filter by it. */
#[TypeScript]
final class MediaUploaderData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
