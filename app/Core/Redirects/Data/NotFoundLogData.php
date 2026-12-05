<?php

declare(strict_types=1);

namespace App\Core\Redirects\Data;

use App\Core\Redirects\Models\NotFoundLog;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A path that answered 404: how often, and when last. */
#[TypeScript]
final class NotFoundLogData extends Data
{
    public function __construct(
        public int $id,
        public string $path,
        public int $hits,
        public string $last_seen_at,
    ) {}

    public static function fromModel(NotFoundLog $row): self
    {
        return new self(
            id: (int) $row->id,
            path: $row->path,
            hits: (int) $row->hits,
            last_seen_at: $row->last_seen_at->toIso8601String(),
        );
    }
}
