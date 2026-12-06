<?php

declare(strict_types=1);

namespace App\Core\Backups\Policies;

use App\Models\User;

/**
 * Backups hold every user, every form submission and every upload, so they are tightly held.
 * `backups.view` and `backups.create` belong to Admin and Super Admin; `backups.download`, which
 * also needs a recent password confirmation, to Super Admin only. Registered as Gate abilities
 * in BackupsServiceProvider.
 */
final class BackupPolicy
{
    public const PERMISSIONS = ['backups.view', 'backups.create', 'backups.download'];

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('backups.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('backups.create');
    }

    public function download(User $actor): bool
    {
        return $actor->checkPermissionTo('backups.download');
    }
}
