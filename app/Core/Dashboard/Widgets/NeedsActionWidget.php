<?php

declare(strict_types=1);

namespace App\Core\Dashboard\Widgets;

use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Data\NeedsActionCardData;
use App\Core\Dashboard\Data\NeedsActionItemData;
use App\Core\Redirects\Models\NotFoundLog;
use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * "Needs your action": entries waiting for review (for those who can publish) and addresses that
 * showed "page not found" (for those who manage redirects). It has no permission of its own; each
 * line checks its own.
 */
final class NeedsActionWidget implements DashboardWidget
{
    /** @var array<int, list<NeedsActionItemData>> items by user id, built once per request */
    private array $items = [];

    public function key(): string
    {
        return 'needs-action';
    }

    public function permission(): ?string
    {
        return null;
    }

    public function column(): string
    {
        return DashboardWidgets::MAIN;
    }

    public function position(): int
    {
        return 20;
    }

    public function data(User $user): Data
    {
        return new NeedsActionCardData($this->items($user));
    }

    public function waiting(User $user): int
    {
        return array_sum(array_map(fn (NeedsActionItemData $item): int => $item->count, $this->items($user)));
    }

    /**
     * @return list<NeedsActionItemData>
     */
    private function items(User $user): array
    {
        if (isset($this->items[(int) $user->id])) {
            return $this->items[(int) $user->id];
        }

        $items = [];
        if ($user->checkPermissionTo('content.publish')) {
            $pending = Entry::query()->where('status', EntryStatus::Pending->value)
                ->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');
            foreach (app(ContentTypeRegistry::class)->all() as $type) {
                $count = (int) ($pending[$type->name] ?? 0);
                if ($count === 0) {
                    continue;
                }
                // Posts and pages have their own wording; custom types share one, with their label.
                $items[] = $type->isBuiltIn()
                    ? new NeedsActionItemData('pending_'.$type->name, $count)
                    : new NeedsActionItemData('pending_entries', $count, $type->name, __($type->label));
            }
        }
        if ($user->checkPermissionTo('redirects.manage')) {
            $count = NotFoundLog::query()->count();
            if ($count > 0) {
                $items[] = new NeedsActionItemData('not_found', $count);
            }
        }

        return $this->items[(int) $user->id] = $items;
    }
}
