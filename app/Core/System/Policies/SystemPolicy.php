<?php

declare(strict_types=1);

namespace App\Core\System\Policies;

use App\Models\User;

/**
 * The system tools screen (task 3.10). Seeing the health checks, clearing caches and reading the
 * logs are separate permissions: logs can hold more about the site than the rest, so only Super
 * Admin has `system.logs` by default. Registered as Gate abilities in SystemServiceProvider.
 */
final class SystemPolicy
{
    public const PERMISSIONS = ['system.view', 'system.cache', 'system.logs'];

    public function view(User $actor): bool
    {
        return $actor->checkPermissionTo('system.view');
    }

    public function clearCache(User $actor): bool
    {
        return $actor->checkPermissionTo('system.cache');
    }

    public function logs(User $actor): bool
    {
        return $actor->checkPermissionTo('system.logs');
    }
}
