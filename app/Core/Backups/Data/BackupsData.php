<?php

declare(strict_types=1);

namespace App\Core\Backups\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Everything the backups screen shows: whether backups can run (`configured`: the archive
 * password is set), the off-site disk name if any, how many are kept, the result of the last run
 * and the files. `last_status` is `ok` or `failed`; `last_offsite` is `none`, `ok` or `failed`.
 */
#[TypeScript]
final class BackupsData extends Data
{
    /**
     * @param  list<BackupData>  $backups
     */
    public function __construct(
        public bool $configured,
        public ?string $offsite_disk,
        public int $keep,
        public ?string $last_status,
        public ?string $last_at,
        public ?string $last_error,
        public ?string $last_offsite,
        public array $backups,
    ) {}
}
