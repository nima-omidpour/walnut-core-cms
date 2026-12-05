<?php

declare(strict_types=1);

namespace App\Core\Redirects\Data;

use App\Core\Redirects\Models\Redirect;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A redirect: paths as stored (decoded), its status, and how often it was followed. */
#[TypeScript]
final class RedirectData extends Data
{
    public function __construct(
        public int $id,
        public string $from_path,
        public string $to_path,
        public int $status_code,
        public int $hits,
        public ?string $last_hit_at,
        public ?string $created_at,
    ) {}

    public static function fromModel(Redirect $redirect): self
    {
        return new self(
            id: (int) $redirect->id,
            from_path: $redirect->from_path,
            to_path: $redirect->to_path,
            status_code: (int) $redirect->status_code,
            hits: (int) $redirect->hits,
            last_hit_at: $redirect->last_hit_at?->toIso8601String(),
            created_at: $redirect->created_at?->toIso8601String(),
        );
    }
}
