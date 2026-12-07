<?php

declare(strict_types=1);

namespace App\Core\Themes\Policies;

use App\Models\User;

/**
 * Choosing the theme and editing its settings (task 3.8). Installing theme files is not covered:
 * that is code, and comes with its own permission (docs/07).
 */
final class ThemePolicy
{
    public const PERMISSIONS = ['themes.manage'];

    public function manage(User $actor): bool
    {
        return $actor->checkPermissionTo('themes.manage');
    }
}
