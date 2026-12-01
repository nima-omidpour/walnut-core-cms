<?php

declare(strict_types=1);

namespace App\Core\Users\Policies;

use App\Core\Users\Models\Role;
use App\Core\Users\Support\DefaultRoles;
use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;

/**
 * Who may manage roles. Needs the `roles.*` permission; a role above the actor's level cannot
 * be edited or deleted, Super Admin is protected, and system roles cannot be deleted.
 */
final class RolePolicy
{
    public function __construct(private readonly PrivilegeGuard $guard) {}

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('roles.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->checkPermissionTo('roles.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('roles.create');
    }

    public function update(User $actor, Role $role): bool
    {
        return $actor->checkPermissionTo('roles.update')
            && $role->name !== DefaultRoles::SUPER_ADMIN
            && $role->level <= $this->guard->level($actor);
    }

    public function delete(User $actor, Role $role): bool
    {
        return $actor->checkPermissionTo('roles.delete')
            && ! $role->is_system
            && $role->level <= $this->guard->level($actor);
    }
}
