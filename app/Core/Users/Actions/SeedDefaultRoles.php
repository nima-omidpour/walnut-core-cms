<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Users\Models\Role;
use App\Core\Users\Support\DefaultRoles;
use Spatie\Permission\Models\Permission;

/**
 * Creates the four system roles and their default permissions. Safe to run again: it never
 * removes permissions an Admin has since changed, it only adds missing defaults.
 */
final class SeedDefaultRoles
{
    public function __construct(private readonly SyncPermissions $syncPermissions) {}

    public function handle(): void
    {
        foreach (DefaultRoles::definitions() as $name => $definition) {
            $role = Role::query()->firstOrNew(['name' => $name, 'guard_name' => 'web']);
            $role->level = $definition['level'];
            $role->is_system = true;
            $role->save();
        }

        // Creates the permission rows and gives Super Admin all of them.
        $registered = $this->syncPermissions->handle();

        foreach (DefaultRoles::definitions() as $name => $definition) {
            if ($definition['permissions'] === null || $definition['permissions'] === []) {
                continue;
            }

            $existing = array_values(array_intersect($definition['permissions'], $registered));
            Role::query()->where('name', $name)->firstOrFail()->givePermissionTo(
                Permission::query()->whereIn('name', $existing)->get(),
            );
        }
    }
}
