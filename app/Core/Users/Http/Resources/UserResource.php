<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Users\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

final class UserResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;
        $user->loadMissing('roles');

        /** @var Collection<int, Role> $roles */
        $roles = $user->roles;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'locale' => $user->locale,
            'is_active' => $user->is_active,
            'roles' => array_values($roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'level' => $role->level,
            ])->all()),
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
            // Send this back with PATCH to get a 409 instead of overwriting someone else's save.
            'updated_at' => $user->updated_at?->toIso8601String(),
        ];
    }
}
