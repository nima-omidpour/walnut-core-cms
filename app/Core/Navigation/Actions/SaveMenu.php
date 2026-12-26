<?php

declare(strict_types=1);

namespace App\Core\Navigation\Actions;

use App\Core\I18n\Locale;
use App\Core\Navigation\Models\Menu;
use App\Core\Navigation\Support\MenuLinks;
use Illuminate\Database\ConnectionInterface;

/**
 * Creates a menu or changes its name, language and location. A location holds one menu per language: giving a menu a
 * location another menu fills moves it, and the other menu is left without one.
 */
final class SaveMenu
{
    public function __construct(
        private readonly ConnectionInterface $database,
        private readonly MenuLinks $links,
    ) {}

    /**
     * @param  array{name?: string, locale?: Locale, location?: string|null}  $data  validated
     */
    public function handle(?Menu $menu, array $data): Menu
    {
        $saved = $this->database->transaction(function () use ($menu, $data): Menu {
            $menu ??= new Menu(['locale' => Locale::default()]);

            if (array_key_exists('name', $data)) {
                $menu->name = trim($data['name']);
            }
            if (array_key_exists('locale', $data)) {
                $menu->locale = $data['locale'];
            }
            if (array_key_exists('location', $data)) {
                $menu->location = $data['location'];
            }
            if ($menu->location !== null && $menu->isDirty(['location', 'locale'])) {
                Menu::query()
                    ->where('location', $menu->location)
                    ->where('locale', $menu->locale->value)
                    ->when($menu->exists, fn ($query) => $query->whereKeyNot($menu->id))
                    ->update(['location' => null]);
            }

            $menu->save();

            return $menu;
        });

        $this->links->forget();

        return $saved;
    }
}
