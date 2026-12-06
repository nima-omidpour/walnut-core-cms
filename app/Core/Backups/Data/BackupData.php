<?php

declare(strict_types=1);

namespace App\Core\Backups\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One backup file: its name, size in bytes and when it was made (ISO 8601, UTC). */
#[TypeScript]
final class BackupData extends Data
{
    public function __construct(
        public string $name,
        public int $size,
        public string $created_at,
    ) {}
}
