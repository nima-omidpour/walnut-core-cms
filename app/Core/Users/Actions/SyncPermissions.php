<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Modules\PermissionRegistry;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\DefaultRoles;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Copies the permissions declared by the core and the enabled modules (PermissionRegistry)
 * into the permissions table, and gives all of them to Super Admin. Additive: a disabled
 * module's permissions stay in the table and on the roles that hold them.
 *
 * Runs from the seeder, `permissions:sync`, and whenever a module is enabled.
 */
final class SyncPermissions
{
    public function __construct(
        private readonly PermissionRegistry $registry,
        private readonly PermissionRegistrar $cache,
    ) {}

    /**
     * @return list<string> the registered permission names
     */
    public function handle(): array
    {
        $names = $this->registry->all();

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $superAdmin = Role::query()->where('name', DefaultRoles::SUPER_ADMIN)->first();
        $superAdmin?->givePermissionTo($names);

        $this->cache->forgetCachedPermissions();

        return $names;
    }
}
