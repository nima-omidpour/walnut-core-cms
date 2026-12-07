<?php

declare(strict_types=1);

namespace App\Core\Auth\Http;

use App\Core\Auth\Data\CurrentUserData;
use App\Core\Auth\Data\TwoFactorStatusData;
use App\Core\Modules\PermissionRegistry;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Builds the signed-in user as returned by login and /me.
 */
final class UserPayload
{
    public function __construct(
        private readonly PermissionRegistry $permissions,
        private readonly Gate $gate,
    ) {}

    public function data(User $user): CurrentUserData
    {
        $gate = $this->gate->forUser($user);

        /** @var list<string> $roles */
        $roles = $user->roles()->orderByDesc('level')->pluck('name')->all();

        return new CurrentUserData(
            id: (int) $user->getKey(),
            name: $user->name,
            email: $user->email,
            mobile: $user->mobile,
            locale: $user->locale,
            roles: $roles,
            // Every declared permission the user passes (through roles or directly).
            permissions: array_values(array_filter(
                $this->permissions->all(),
                fn (string $permission): bool => $gate->allows($permission),
            )),
            two_factor: TwoFactorStatusData::fromUser($user),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function for(User $user): array
    {
        return $this->data($user)->toArray();
    }
}
