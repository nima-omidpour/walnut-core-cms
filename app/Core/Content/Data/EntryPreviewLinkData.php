<?php

declare(strict_types=1);

namespace App\Core\Content\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A signed preview link (relative to the site), valid until `expires_at` and only for its user. */
#[TypeScript]
final class EntryPreviewLinkData extends Data
{
    public function __construct(
        public string $url,
        public string $expires_at,
    ) {}
}
