<?php

declare(strict_types=1);

namespace App\Core\Settings\Policies;

use App\Models\User;

/**
 * Settings groups. `settings.view` and `settings.update` cover the general and maintenance
 * groups; the scripts group (header and footer code) needs `settings.scripts` instead.
 * Registered as Gate abilities in SettingsServiceProvider; the group name is the route parameter.
 */
final class SettingsPolicy
{
    public const PERMISSIONS = ['settings.view', 'settings.update', 'settings.scripts'];

    public const SCRIPTS_GROUP = 'scripts';

    /** The settings list: for those who may read at least one group (task 2.5). */
    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('settings.view') || $actor->checkPermissionTo('settings.scripts');
    }

    public function view(User $actor, string $group): bool
    {
        return $actor->checkPermissionTo($this->permission($group, 'settings.view'));
    }

    public function update(User $actor, string $group): bool
    {
        return $actor->checkPermissionTo($this->permission($group, 'settings.update'));
    }

    private function permission(string $group, string $default): string
    {
        return $group === self::SCRIPTS_GROUP ? 'settings.scripts' : $default;
    }
}
