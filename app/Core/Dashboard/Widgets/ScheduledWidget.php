<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Widgets;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Data\DashboardEntryData;
use App\Core\Dashboard\Data\ScheduledCardData;
use App\Models\User;
use Spatie\LaravelData\Data;

/** "Scheduled": the five entries that go live next. */
final class ScheduledWidget implements DashboardWidget
{
    public function key(): string
    {
        return 'scheduled';
    }

    public function permission(): string
    {
        return 'content.view';
    }

    public function column(): string
    {
        return DashboardWidgets::SIDE;
    }

    public function position(): int
    {
        return 10;
    }

    public function data(User $user): Data
    {
        $entries = Entry::query()
            ->where('status', EntryStatus::Scheduled->value)
            ->orderBy('published_at')->orderBy('id')
            ->limit(5)
            ->get(['id', 'type', 'title', 'published_at']);

        return new ScheduledCardData(
            $entries->map(fn (Entry $entry): DashboardEntryData => DashboardEntryData::fromModel($entry, publishTime: true))->all(),
        );
    }

    public function waiting(User $user): int
    {
        return 0;
    }
}
