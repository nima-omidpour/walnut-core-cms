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
     * @return array{id: int, name: string, email: string, mobile: string|null, locale: string, permissions: list<string>}
     */
    public function for(User $user): array
    {
        $gate = $this->gate->forUser($user);

        return [
            'id' => (int) $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'locale' => $user->locale,
            // Every declared permission the user passes. Roles and permissions arrive in 0.8.
            'permissions' => array_values(array_filter(
                $this->permissions->all(),
                fn (string $permission): bool => $gate->allows($permission),
            )),
        ];
    }
}
