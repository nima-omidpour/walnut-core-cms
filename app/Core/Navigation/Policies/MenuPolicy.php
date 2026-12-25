<?php

declare(strict_types=1);

namespace App\Core\Navigation\Policies;

use App\Core\Navigation\Models\Menu;
use App\Models\User;

/**
 * Menus are site appearance: one permission, `menus.manage`, lists, creates, changes, assigns
 * and deletes them. Linking an entry also needs `content.view` (the builder's entry search, and SaveMenuItems).
 */
final class MenuPolicy
{
    public const PERMISSIONS = ['menus.manage'];

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('menus.manage');
    }

    public function view(User $actor, Menu $menu): bool
    {
        return $actor->checkPermissionTo('menus.manage');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('menus.manage');
    }

    public function update(User $actor, Menu $menu): bool
    {
        return $actor->checkPermissionTo('menus.manage');
    }

    public function delete(User $actor, Menu $menu): bool
    {
        return $actor->checkPermissionTo('menus.manage');
    }
}
