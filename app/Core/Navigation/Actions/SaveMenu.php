<?php

declare(strict_types=1);

namespace App\Core\Navigation\Actions;

use App\Core\Navigation\Models\Menu;
use App\Core\Navigation\Support\MenuLinks;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates a menu or changes its name and location. A location holds one menu: giving a menu a
 * location another menu fills moves it, and the other menu is left without one.
 */
final class SaveMenu
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly MenuLinks $links,
    ) {}

    /**
     * @param  array{name?: string, location?: string|null}  $data  validated
     */
    public function handle(?Menu $menu, array $data): Menu
    {
        $saved = $this->database->transaction(function () use ($menu, $data): Menu {
            $menu ??= new Menu;

            if (array_key_exists('name', $data)) {
                $menu->name = trim($data['name']);
            }
            if (array_key_exists('location', $data)) {
                $location = $data['location'];
                if ($location !== null) {
                    Menu::query()
                        ->where('location', $location)
                        ->when($menu->exists, fn ($query) => $query->whereKeyNot($menu->id))
                        ->update(['location' => null]);
                }
                $menu->location = $location;
            }

            $menu->save();

            return $menu;
        });

        $this->links->forget();

        return $saved;
    }
}
