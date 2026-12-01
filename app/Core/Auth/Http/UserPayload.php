<?php

declare(strict_types=1);

namespace App\Core\Auth\Http;

use App\Core\Modules\PermissionRegistry;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * The signed-in user as returned by login and /me. Replaced by a laravel-data class when
 * typed API responses arrive (task 0.10).
 */
final class UserPayload
{
    public function __construct(
        private readonly PermissionRegistry $permissions,
        private readonly Gate $gate,
    ) {}

    /**
     * @return array{id: int, name: string, email: string, mobile: string|null, locale: string, roles: list<string>, permissions: list<string>}
     */
    public function for(User $user): array
    {
        $gate = $this->gate->forUser($user);

        /** @var list<string> $roles */
        $roles = $user->roles()->orderByDesc('level')->pluck('name')->all();

        return [
            'id' => (int) $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'locale' => $user->locale,
            'roles' => $roles,
            // Every declared permission the user passes (through roles or directly).
            'permissions' => array_values(array_filter(
                $this->permissions->all(),
                fn (string $permission): bool => $gate->allows($permission),
            )),
        ];
    }
}
