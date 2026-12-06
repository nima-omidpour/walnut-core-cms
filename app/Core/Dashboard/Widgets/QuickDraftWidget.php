<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Widgets;

use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Data\EmptyCardData;
use App\Models\User;
use Spatie\LaravelData\Data;

/** "Quick draft": a title and a few lines saved as a draft post through `POST /entries`. */
final class QuickDraftWidget implements DashboardWidget
{
    public function key(): string
    {
        return 'quick-draft';
    }

    public function permission(): string
    {
        return 'content.create';
    }

    public function column(): string
    {
        return DashboardWidgets::SIDE;
    }

    public function position(): int
    {
        return 30;
    }

    public function data(User $user): Data
    {
        return new EmptyCardData;
    }

    public function waiting(User $user): int
    {
        return 0;
    }
}
