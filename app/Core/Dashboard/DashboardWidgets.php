<?php

declare(strict_types=1);

namespace App\Core\Dashboard;

use App\Models\User;

/**
 * The registry of dashboard cards (task 1.21). One per application; modules add their cards in
 * their service provider's `boot()`. Registering a key twice replaces the earlier widget.
 */
final class DashboardWidgets
{
    public const MAIN = 'main';

    public const SIDE = 'side';

    /** @var array<string, DashboardWidget> */
    private array $widgets = [];

    public function register(DashboardWidget $widget): void
    {
        $this->widgets[$widget->key()] = $widget;
    }

    /**
     * The widgets this user may see, in column and position order.
     *
     * @return list<DashboardWidget>
     */
    public function visibleTo(User $user): array
    {
        $visible = array_values(array_filter(
            $this->widgets,
            fn (DashboardWidget $widget): bool => $widget->permission() === null || $user->checkPermissionTo($widget->permission()),
        ));
        usort($visible, fn (DashboardWidget $a, DashboardWidget $b): int => [$a->column() === self::MAIN ? 0 : 1, $a->position()]
            <=> [$b->column() === self::MAIN ? 0 : 1, $b->position()]);

        return $visible;
    }
}
