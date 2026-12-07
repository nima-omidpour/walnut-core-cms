<?php

declare(strict_types=1);

namespace App\Core\Users\Data;

use App\Core\Users\Models\Role;
use App\Core\Users\Support\RoleUserCounts;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A role in the admin roles API. Timestamps are ISO 8601 strings in UTC.
 */
#[TypeScript]
final class RoleData extends Data
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $level,
        public bool $is_system,
        public bool $requires_two_factor,
        public array $permissions,
        public int $users_count,
        public ?string $created_at,
        public ?string $updated_at,
    ) {}

    public static function fromModel(Role $role): self
    {
        $role->loadMissing('permissions');

        // The list endpoint counts a whole page at once and sets users_count; single roles count here.
        $usersCount = array_key_exists('users_count', $role->getAttributes())
            ? (int) $role->getAttribute('users_count')
            : RoleUserCounts::forRole((int) $role->id);

        /** @var list<string> $permissions */
        $permissions = $role->permissions->pluck('name')->sort()->values()->all();

        return new self(
            id: (int) $role->id,
            name: $role->name,
            level: (int) $role->level,
            is_system: (bool) $role->is_system,
            requires_two_factor: (bool) $role->requires_two_factor,
            permissions: $permissions,
            users_count: $usersCount,
            created_at: $role->created_at?->toIso8601String(),
            updated_at: $role->updated_at?->toIso8601String(),
        );
    }
}
