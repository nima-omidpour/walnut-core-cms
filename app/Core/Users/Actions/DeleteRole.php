<?php

declare(strict_types=1);

namespace App\Core\Users\Actions;

use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Exceptions\RoleInUse;
use App\Core\Users\Models\Role;
use App\Core\Users\Support\PrivilegeGuard;
use App\Core\Users\Support\RoleUserCounts;
use App\Models\User;

/**
 * Deletes a custom role. System roles cannot be deleted, a role above the actor's level cannot
 * be touched, and a role that still has users must be emptied first.
 */
final class DeleteRole
{
    public function __construct(private readonly PrivilegeGuard $guard) {}

    /**
     * @throws PrivilegeEscalation
     * @throws RoleInUse
     */
    public function handle(User $actor, Role $role): void
    {
        if ($role->is_system) {
            throw PrivilegeEscalation::protectedRole();
        }

        $this->guard->assertMayManageRole($actor, $role);

        $users = RoleUserCounts::forRole((int) $role->id);
        if ($users > 0) {
            throw new RoleInUse($users);
        }

        $role->delete();
    }
}
