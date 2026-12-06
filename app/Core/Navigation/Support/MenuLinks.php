<?php

declare(strict_types=1);

namespace App\Core\Navigation\Support;

use App\Core\Content\Models\Entry;
use App\Core\Content\Support\EntryUrl;
use App\Core\Navigation\Models\Menu;
use App\Core\Navigation\Models\MenuItem;
use App\Core\PageCache\PageCache;
use Illuminate\Database\DatabaseManager;

/**
 * The links of the menu in a theme location, for the `theme.menu_items` filter: nested, in
 * order, with entry links pointing at the entry's current address. An entry that is not
 * published (draft, scheduled, in the trash or deleted) is left out with the items under it.
 * All placed menus are read together, once per request; saving a menu forgets what was read.
 *
 * @phpstan-type Link array{label: string, url: string, new_tab: bool, children: list<mixed>}
 */
final class MenuLinks
{
    /** @var array<string, list<array<string, mixed>>>|null links by location; null until read */
    private ?array $read = null;

    /**
     * @param  mixed  $items  links from earlier filters; replaced when a menu fills the location
     */
    public function filter(mixed $items, string $location): mixed
    {
        $links = $this->forLocation($location);

        return $links === null ? $items : $links;
    }

    /**
     * @return list<array<string, mixed>>|null null when no menu fills the location
     */
    public function forLocation(string $location): ?array
    {
        if ($this->read === null) {
            $this->read = [];
            // Every placed menu at once: a layout usually shows several locations.
            $menus = Menu::query()->whereNotNull('location')->with('items.linkable')->get();
            foreach ($menus as $menu) {
                $children = [];
                foreach ($menu->items as $item) {
                    $children[$item->parent_id ?? 0][] = $item;
                }
                $this->read[(string) $menu->location] = $this->branch($children, 0);
            }
        }

        return $this->read[$location] ?? null;
    }

    public function __construct(
        private readonly PageCache $pages,
        private readonly DatabaseManager $database,
    ) {}

    /** A menu changed: forget what was read, and (once saved) every cached page, as all show menus. */
    public function forget(): void
    {
        $this->read = null;
        $this->database->connection()->afterCommit(fn () => $this->pages->flush());
    }

    /**
     * @param  array<int, list<MenuItem>>  $children
     * @return list<array<string, mixed>>
     */
    private function branch(array $children, int $parent): array
    {
        $links = [];
        foreach ($children[$parent] ?? [] as $item) {
            $url = $this->url($item);
            if ($url === null) {
                continue;
            }
            $links[] = [
                'label' => $item->label,
                'url' => $url,
                'new_tab' => $item->new_tab,
                'children' => $this->branch($children, (int) $item->id),
            ];
        }

        return $links;
    }

    private function url(MenuItem $item): ?string
    {
        if ($item->linkable_type === null) {
            return $item->url;
        }
        $entry = $item->linkable;

        return $entry instanceof Entry && ! $entry->trashed() && $entry->isPublished()
            ? EntryUrl::path($entry)
            : null;
    }
}
