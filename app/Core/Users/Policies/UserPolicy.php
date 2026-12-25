<?php

declare(strict_types=1);

namespace App\Core\Users\Policies;

use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;

/**
 * Who may manage users. Needs the `users.*` permission, and for a specific user also a level
 * at least equal to theirs and every permission they hold; nobody deletes themselves. Role and last-Super-Admin rules are
 * enforced in the Actions.
 */
final class UserPolicy
{
    public function __construct(private readonly PrivilegeGuard $guard) {}

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->checkPermissionTo('users.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('users.create');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->checkPermissionTo('users.update') && $this->mayManage($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->checkPermissionTo('users.delete')
            && $actor->isNot($target)
            && $this->mayManage($actor, $target);
    }

    private function mayManage(User $actor, User $target): bool
    {
        return $this->guard->mayManageUser($actor, $target);
    }
}
