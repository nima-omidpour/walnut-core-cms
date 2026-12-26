<?php

declare(strict_types=1);

namespace App\Core\Themes;

use App\Core\Hooks\CoreHooks;
use App\Core\Hooks\HookManager;
use App\Core\I18n\Digits;
use App\Core\I18n\JalaliDate;
use App\Core\I18n\LanguageLinks;
use App\Core\I18n\SiteLanguages;
use App\Core\I18n\SiteUrl;
use Illuminate\Support\HtmlString;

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
        private SiteDetails $site,
        private LanguageLinks $languageLinks,
    ) {}

    /**
     * What every layout prints at the end of `<head>` (like WordPress's wp_head): the theme's
     * changed colours as CSS variables (after the stylesheet, so they win), the favicon and the
     * site's header code. The header code is raw HTML on purpose; only Admin can change it,
     * after password confirmation, and every change is logged (task 1.14, docs/07).
     */
    public function head(): HtmlString
    {
        $site = $this->site->get();
        $html = '';

        $css = $this->manager->settingsCss();
        if ($css !== '') {
            $html .= '<style>'.$css.'</style>'."\n";
        }

        if ($site['favicon'] !== null) {
            $html .= '<link rel="icon" href="'.e($site['favicon']).'">'."\n";
        }
        if ($site['header_script'] !== null) {
            $html .= "<!-- header code (settings) -->\n".$site['header_script']."\n";
        }

        return new HtmlString($html);
    }

    /** What every layout prints just before `</body>`: the site's footer code (see head()). */
    public function footer(): HtmlString
    {
        $script = $this->site->get()['footer_script'];

        return new HtmlString($script === null ? '' : "<!-- footer code (settings) -->\n".$script."\n");
    }

    /**
     * The value of a setting the theme declares in theme.json, or null when it declares none by
     * that name. Print it escaped, like any other value. On a page in an additional language, a
     * setting `<key>_<language>` (`footer_text_en`) wins when the theme declares it and it is filled.
     */
    public function setting(string $key): string|bool|null
    {
        $values = $this->manager->settingValues();
        $locale = SiteLanguages::current();
        $own = $locale->isDefault() ? null : ($values[$key.'_'.$locale->value] ?? null);

        return $own !== null && $own !== '' ? $own : ($values[$key] ?? null);
    }

    /** URL of an asset in the active theme (or its parent), or null if neither has it. */
    public function asset(string $path): ?string
    {
        return $this->manager->assetUrl($path);
    }

    /** The address of a path in the language of the page: `/` is `/ar` on an Arabic page. */
    public function url(string $path = '/'): string
    {
        return SiteUrl::to($path);
    }

    /**
     * The language switcher's links: one per language of the site, empty when it has only one.
     * Each leads to this page in that language, or to that language's home page when there is no
     * translation (`translated` is false).
     *
     * @return list<array{code: string, label: string, url: string, direction: string, current: bool, translated: bool}>
     */
    public function languages(): array
    {
        return $this->languageLinks->switcher();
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

    /** A number or a text holding numbers, with the page language's digits (Persian in Persian). */
    public function digits(string|int $value): string
    {
        return str_starts_with($this->lang(), 'fa') ? Digits::toPersian($value) : (string) $value;
    }

    /**
     * A `tel:` link for a phone number as someone typed it (Persian digits, spaces, dashes), or
     * null when it holds no number.
     */
    public function telUrl(string $phone): ?string
    {
        $number = preg_replace('/[^0-9+]/', '', Digits::toLatin($phone)) ?? '';

        return $number === '' ? null : 'tel:'.$number;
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
