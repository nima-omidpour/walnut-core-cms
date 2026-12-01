<?php

declare(strict_types=1);

namespace App\Core\Users\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\RoleUserCounts;
use Illuminate\Http\Request;

final class RoleResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Role $role */
        $role = $this->resource;
        $role->loadMissing('permissions');

        // The list endpoint counts a whole page at once and sets users_count; single roles count here.
        $usersCount = array_key_exists('users_count', $role->getAttributes())
            ? (int) $role->getAttribute('users_count')
            : RoleUserCounts::forRole((int) $role->id);

        /** @var list<string> $permissions */
        $permissions = $role->permissions->pluck('name')->sort()->values()->all();

        return [
            'id' => $role->id,
            'name' => $role->name,
            'level' => $role->level,
            'is_system' => $role->is_system,
            'permissions' => $permissions,
            'users_count' => $usersCount,
            'created_at' => $role->created_at?->toIso8601String(),
            'updated_at' => $role->updated_at?->toIso8601String(),
        ];
    }
}
