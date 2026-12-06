<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Widgets;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Data\DashboardEntryData;
use App\Core\Dashboard\Data\DraftsCardData;
use App\Models\User;
use Spatie\LaravelData\Data;

/** "Continue writing": the user's own latest drafts. */
final class DraftsWidget implements DashboardWidget
{
    private const SHOWN = 5;

    public function key(): string
    {
        return 'drafts';
    }

    public function permission(): string
    {
        return 'content.view';
    }

    public function column(): string
    {
        return DashboardWidgets::MAIN;
    }

    public function position(): int
    {
        return 10;
    }

    public function data(User $user): Data
    {
        $drafts = Entry::query()
            ->where('author_id', $user->id)
            ->where('status', EntryStatus::Draft->value)
            ->orderByDesc('updated_at')->orderByDesc('id');

        $entries = (clone $drafts)->limit(self::SHOWN)->get(['id', 'type', 'title', 'updated_at']);

        return new DraftsCardData(
            entries: $entries->map(fn (Entry $entry): DashboardEntryData => DashboardEntryData::fromModel($entry))->all(),
            total: $drafts->count(),
        );
    }

    public function waiting(User $user): int
    {
        return 0;
    }
}
