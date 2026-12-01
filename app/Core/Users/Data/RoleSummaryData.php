<?php

declare(strict_types=1);

namespace App\Core\Users\Data;

use App\Core\Users\Models\Role;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A role as listed on a user.
 */
#[TypeScript]
final class RoleSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public int $level,
    ) {}

    public static function fromModel(Role $role): self
    {
        return new self(
            id: (int) $role->id,
            name: $role->name,
            level: (int) $role->level,
        );
    }
}
