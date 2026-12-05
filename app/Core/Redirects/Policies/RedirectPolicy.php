<?php

declare(strict_types=1);

namespace App\Core\Redirects\Policies;

use App\Core\Redirects\Models\Redirect;
use App\Models\User;

/**
 * One permission, `redirects.manage`, covers redirects, their CSV import and the 404 log
 * (Admin and Editor by default).
 */
final class RedirectPolicy
{
    public const PERMISSIONS = ['redirects.manage'];

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('redirects.manage');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('redirects.manage');
    }

    public function update(User $actor, Redirect $redirect): bool
    {
        return $actor->checkPermissionTo('redirects.manage');
    }

    public function delete(User $actor, Redirect $redirect): bool
    {
        return $actor->checkPermissionTo('redirects.manage');
    }
}
