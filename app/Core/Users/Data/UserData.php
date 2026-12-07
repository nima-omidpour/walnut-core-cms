<?php

declare(strict_types=1);

namespace App\Core\Users\Data;

use App\Core\Users\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A user in the admin users API. Timestamps are ISO 8601 strings in UTC.
 */
#[TypeScript]
final class UserData extends Data
{
    /**
     * @param  list<RoleSummaryData>  $roles
     * @param  string|null  $updated_at  send back with PATCH to get a 409 instead of overwriting someone else's save
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $mobile,
        public string $locale,
        public bool $is_active,
        public array $roles,
        public bool $two_factor_enabled,
        public ?string $last_login_at,
        public ?string $created_at,
        public ?string $updated_at,
    ) {}

    public static function fromModel(User $user): self
    {
        $user->loadMissing('roles');

        /** @var Collection<int, Role> $roles */
        $roles = $user->roles;

        return new self(
            id: (int) $user->id,
            name: $user->name,
            email: $user->email,
            mobile: $user->mobile,
            locale: $user->locale,
            is_active: (bool) $user->is_active,
            roles: array_values($roles->map(fn (Role $role): RoleSummaryData => RoleSummaryData::fromModel($role))->all()),
            two_factor_enabled: $user->hasTwoFactorEnabled(),
            last_login_at: $user->last_login_at?->toIso8601String(),
            created_at: $user->created_at?->toIso8601String(),
            updated_at: $user->updated_at?->toIso8601String(),
        );
    }
}
