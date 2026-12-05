<?php

declare(strict_types=1);

namespace App\Core\Navigation\Actions;

use App\Core\Navigation\Models\Menu;
use App\Core\Navigation\Support\MenuLinks;

/** Deletes a menu and its items; its location, if any, shows no menu until another fills it. */
final class DeleteMenu
{
    public function __construct(private readonly MenuLinks $links) {}

    public function handle(Menu $menu): void
    {
        // menu_items go with it (cascade).
        $menu->delete();
        $this->links->forget();
    }
}
