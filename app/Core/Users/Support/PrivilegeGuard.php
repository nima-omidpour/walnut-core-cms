<?php

declare(strict_types=1);

namespace App\Core\Users\Support;

use App\Core\Users\Exceptions\LastSuperAdmin;
use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Models\Role;
use App\Models\User;

/**
 * The privilege-escalation rules from docs/07:
 * - a user cannot grant a role or permission they do not hold;
 * - a user cannot edit or delete a user (or edit a role) with a higher level than their own, nor a
 *   user who holds a permission they lack: with that account's password they would hold it too;
 * - the last active Super Admin cannot be deleted, demoted or deactivated.
 *
 * A user's level is the highest level among their roles (no role means 0).
 */
final class PrivilegeGuard
{
    public function level(User $user): int
    {
        return (int) $user->roles()->max('level');
    }

    public function isSuperAdmin(User $user): bool
    {
        return $user->roles()->where('name', DefaultRoles::SUPER_ADMIN)->exists();
    }

    /**
     * Permission names the user holds, through roles or directly.
     *
     * @return list<string>
     */
    public function heldPermissions(User $user): array
    {
        /** @var list<string> $names */
        $names = $user->getAllPermissions()->pluck('name')->all();

        return $names;
    }

    /**
     * @param  list<string>  $permissions  permission names about to be granted
     *
     * @throws PrivilegeEscalation when the actor lacks any of them
     */
    public function assertMayGrantPermissions(User $actor, array $permissions): void
    {
        $lacking = array_values(array_diff($permissions, $this->heldPermissions($actor)));

        if ($lacking !== []) {
            throw PrivilegeEscalation::permissions($lacking);
        }
    }

    /**
     * @param  iterable<Role>  $roles
     *
     * @throws PrivilegeEscalation when a role is above the actor's level or carries permissions they lack
     */
    public function assertMayAssignRoles(User $actor, iterable $roles): void
    {
        $level = $this->level($actor);

        foreach ($roles as $role) {
            if ($role->level > $level) {
                throw PrivilegeEscalation::role($role->name);
            }

            $this->assertRolePermissionsHeld($actor, $role);
        }
    }

    /** Whether the target has neither a higher level than the actor nor a permission they lack. */
    public function mayManageUser(User $actor, User $target): bool
    {
        return $actor->is($target)
            || ($this->level($target) <= $this->level($actor) && $this->permissionsBeyond($actor, $target) === []);
    }

    /**
     * @throws PrivilegeEscalation when the target has a higher level, or a permission the actor lacks
     */
    public function assertMayManageUser(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            return;
        }
        if ($this->level($target) > $this->level($actor)) {
            throw PrivilegeEscalation::higherUser();
        }

        $beyond = $this->permissionsBeyond($actor, $target);
        if ($beyond !== []) {
            throw PrivilegeEscalation::userWithMore($beyond);
        }
    }

    /**
     * @throws PrivilegeEscalation when the role is above the actor's level
     */
    public function assertMayManageRole(User $actor, Role $role): void
    {
        if ($role->level > $this->level($actor)) {
            throw PrivilegeEscalation::higherRole();
        }
    }

    /**
     * @throws LastSuperAdmin when the target is the only active Super Admin
     */
    public function assertNotLastSuperAdmin(User $target): void
    {
        if (! $this->isSuperAdmin($target) || ! $target->is_active) {
            return;
        }

        $activeSuperAdmins = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', DefaultRoles::SUPER_ADMIN))
            ->count();

        if ($activeSuperAdmins <= 1) {
            throw new LastSuperAdmin;
        }
    }

    /**
     * @return list<string>
     */
    private function permissionsBeyond(User $actor, User $target): array
    {
        return array_values(array_diff($this->heldPermissions($target), $this->heldPermissions($actor)));
    }

    private function assertRolePermissionsHeld(User $actor, Role $role): void
    {
        /** @var list<string> $rolePermissions */
        $rolePermissions = $role->permissions()->pluck('name')->all();

        $this->assertMayGrantPermissions($actor, $rolePermissions);
    }
}
