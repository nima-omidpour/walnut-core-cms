<?php

declare(strict_types=1);

namespace App\Core\Activity\Policies;

use App\Models\User;

/** The activity screen: `activity.view` (Super Admin and Admin by default). The log is read-only. */
final class ActivityPolicy
{
    public const PERMISSIONS = ['activity.view'];

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('activity.view');
    }
}
