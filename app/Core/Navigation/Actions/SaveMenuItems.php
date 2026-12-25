<?php

declare(strict_types=1);

namespace App\Core\Navigation\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Content\Blocks\SafeUrl;
use App\Core\Content\Models\Entry;
use App\Core\Navigation\Enums\MenuLinkType;
use App\Core\Navigation\Models\Menu;
use App\Core\Navigation\Models\MenuItem;
use App\Core\Navigation\Support\MenuLinks;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Saves a menu's items as the builder shows them: the whole list replaces what was there. Items
 * come in tree order (a parent before its children), each with a key from the builder and its
 * parent's key. Checked as a whole before anything is written: parents must come earlier, at
 * most MAX_DEPTH levels, entries must exist, and URLs pass the scheme allow-list (docs/07).
 * Linking an entry the menu does not link yet needs `content.view`: the answer holds its title.
 * Errors are 422 on `items.{index}.{field}`.
 */
final class SaveMenuItems
{
    public const MAX_DEPTH = 3;

    public const MAX_ITEMS = 300;

    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly MenuLinks $links,
    ) {}

    /**
     * @param  list<array{key: string, parent_key: string|null, label: string, type: string, entry_id: int|null, url: string|null, new_tab: bool}>  $items  validated
     * @param  User|null  $actor  who saves; null for trusted system code
     *
     * @throws ValidationException
     */
    public function handle(Menu $menu, array $items, ?User $actor = null): Menu
    {
        $this->check($menu, $items, $actor);

        $this->database->transaction(function () use ($menu, $items): void {
            // Locked, so two people saving the same menu take turns.
            Menu::query()->whereKey($menu->id)->lockForUpdate()->first();

            // The activity log records each save with the item count before and after (task 2.6).
            $previous = MenuItem::query()->where('menu_id', $menu->id)->count();
            MenuItem::query()->where('menu_id', $menu->id)->delete();
            ActivityLog::record(
                ActivityLog::NAVIGATION,
                'items_saved',
                $menu,
                $menu->name,
                ActivityLog::diff(['items' => $previous], ['items' => count($items)]),
            );

            $ids = [];
            $positions = [];
            foreach ($items as $item) {
                $parentId = $item['parent_key'] === null ? null : $ids[$item['parent_key']];
                $slot = $parentId ?? 0;
                $positions[$slot] = ($positions[$slot] ?? -1) + 1;
                $isEntry = $item['type'] === MenuLinkType::Entry->value;

                $created = MenuItem::query()->create([
                    'menu_id' => $menu->id,
                    'parent_id' => $parentId,
                    'position' => $positions[$slot],
                    'label' => trim($item['label']),
                    'linkable_type' => $isEntry ? Entry::class : null,
                    'linkable_id' => $isEntry ? $item['entry_id'] : null,
                    'url' => $isEntry ? null : trim((string) $item['url']),
                    'new_tab' => $item['new_tab'],
                ]);
                $ids[$item['key']] = (int) $created->id;
            }

            $menu->touch();
        });

        $this->links->forget();

        return $menu->refresh();
    }

    /**
     * @param  list<array{key: string, parent_key: string|null, label: string, type: string, entry_id: int|null, url: string|null, new_tab: bool}>  $items
     *
     * @throws ValidationException
     */
    private function check(Menu $menu, array $items, ?User $actor): void
    {
        $depths = [];
        $entryIds = [];
        foreach ($items as $index => $item) {
            $parent = $item['parent_key'];
            if ($parent !== null && ! array_key_exists($parent, $depths)) {
                throw ValidationException::withMessages([
                    "items.$index.parent_key" => __('A menu item must come after the item it is nested under.'),
                ]);
            }
            $depth = $parent === null ? 1 : $depths[$parent] + 1;
            if ($depth > self::MAX_DEPTH) {
                throw ValidationException::withMessages([
                    "items.$index.parent_key" => __('Menu items can be nested at most :depth levels deep.', ['depth' => self::MAX_DEPTH]),
                ]);
            }
            $depths[$item['key']] = $depth;

            if ($item['type'] === MenuLinkType::Entry->value) {
                $entryIds[$index] = (int) $item['entry_id'];
            } elseif (! SafeUrl::isAllowed(trim((string) $item['url']))) {
                throw ValidationException::withMessages([
                    "items.$index.url" => __('Use a link starting with https://, http://, /, #, mailto: or tel:.'),
                ]);
            }
        }

        if ($entryIds !== [] && $actor !== null && ! Gate::forUser($actor)->allows('viewAny', Entry::class)) {
            $linked = MenuItem::query()->where('menu_id', $menu->id)->where('linkable_type', Entry::class)
                ->pluck('linkable_id')->map(fn ($id): int => (int) $id)->all();
            foreach ($entryIds as $index => $id) {
                if (! in_array($id, $linked, true)) {
                    // Said before looking the entry up, so it does not show whether it exists.
                    throw ValidationException::withMessages([
                        "items.$index.entry_id" => __('You may not link pages or posts, because you cannot view them.'),
                    ]);
                }
            }
        }

        if ($entryIds !== []) {
            $known = Entry::withTrashed()->whereKey(array_values(array_unique($entryIds)))->pluck('id')
                ->map(fn ($id): int => (int) $id)->all();
            foreach ($entryIds as $index => $id) {
                if (! in_array($id, $known, true)) {
                    throw ValidationException::withMessages([
                        "items.$index.entry_id" => __('The linked page or post no longer exists.'),
                    ]);
                }
            }
        }
    }
}
