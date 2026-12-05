<?php

declare(strict_types=1);

namespace App\Core\Media\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** The library at a glance, and the upload rules the drop zone states. */
#[TypeScript]
final class MediaSummaryData extends Data
{
    /**
     * @param  list<string>  $extensions
     */
    public function __construct(
        public int $files,
        public int $bytes,
        public int $max_upload_bytes,
        public array $extensions,
    ) {}
}
