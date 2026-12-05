<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\I18n\Digits;
use App\Core\I18n\JalaliDate;

/**
 * What theme templates get as `$theme`: asset URLs, menus, language and direction. Templates
 * hold no logic beyond calling these (docs/06: themes contain no business logic).
 */
final readonly class ThemeView
{
    private const RTL_LANGUAGES = ['fa', 'ar', 'he'];

    private const SAFE_URL = '#^(https?://|/|\#|mailto:|tel:)#i';

    private const MAX_MENU_DEPTH = 3;

    public function __construct(
        private ThemeManager $manager,
        private MenuLocationRegistry $menuLocations,
        private HookManager $hooks,
    ) {}

    /** URL of an asset in the active theme (or its parent), or null if neither has it. */
    public function asset(string $path): ?string
    {
        return $this->manager->assetUrl($path);
    }

    public function lang(): string
    {
        return str_replace('_', '-', app()->getLocale());
    }

    public function direction(): string
    {
        $base = strtolower(explode('-', $this->lang())[0]);

        return in_array($base, self::RTL_LANGUAGES, true) ? 'rtl' : 'ltr';
    }

    /**
     * The links for a menu location. Modules provide them through the `theme.menu_items`
     * filter; links with unsafe schemes (such as `javascript:`) or missing text are dropped,
     * with whatever is nested under them. `children` nests at most MAX_MENU_DEPTH levels;
     * `new_tab` links are meant to get `target="_blank" rel="noopener noreferrer"`.
     *
     * @return list<array{label: string, url: string, new_tab: bool, children: list<array<string, mixed>>}>
     */
    public function menu(string $location): array
    {
        if (! $this->menuLocations->has($location)) {
            return [];
        }

        return $this->links($this->hooks->applyFilters(CoreHooks::THEME_MENU_ITEMS, [], $location), 1);
    }

    /**
     * @return list<array{label: string, url: string, new_tab: bool, children: list<array<string, mixed>>}>
     */
    private function links(mixed $items, int $depth): array
    {
        if (! is_array($items) || $depth > self::MAX_MENU_DEPTH) {
            return [];
        }

        $links = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = $item['label'] ?? null;
            $url = $item['url'] ?? null;
            if (is_string($label) && trim($label) !== '' && is_string($url) && preg_match(self::SAFE_URL, $url) === 1) {
                $links[] = [
                    'label' => $label,
                    'url' => $url,
                    'new_tab' => ($item['new_tab'] ?? false) === true,
                    'children' => $this->links($item['children'] ?? [], $depth + 1),
                ];
            }
        }

        return $links;
    }

    /** This year for the footer: Jalali with Persian digits in Persian, Gregorian otherwise. */
    public function year(): string
    {
        if ($this->direction() === 'rtl' && str_starts_with($this->lang(), 'fa')) {
            return Digits::toPersian(JalaliDate::format(now(), 'Y'));
        }

        return now()->format('Y');
    }
}
