<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Policies;

use App\Models\User;

/**
 * Every signed-in user may open the dashboard; what it shows is decided card by card, each by its
 * own permission (DashboardWidget::permission()).
 */
final class DashboardPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }
}
