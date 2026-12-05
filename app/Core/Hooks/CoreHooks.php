<?php

declare(strict_types=1);

namespace App\Core\Hooks;

use ReflectionClass;

/**
 * Names of the hooks the core fires. Documented in docs/10-hooks.md; a test checks that
 * this list, that document and the code stay in sync. Fire core hooks only through these
 * constants, never with string literals.
 */
final class CoreHooks
{
    /** Action. All enabled modules have been loaded. Arguments: array<string, ModuleManifest> $modules. */
    public const MODULES_LOADED = 'modules.loaded';

    /** Action. A module was enabled. Arguments: ModuleManifest $module. */
    public const MODULE_ENABLED = 'module.enabled';

    /** Action. A module was disabled. Arguments: string $name. */
    public const MODULE_DISABLED = 'module.disabled';

    /** Action. Settings in a group changed. Arguments: string $group, list<string> $changedKeys (never the values). */
    public const SETTINGS_UPDATED = 'settings.updated';

    /** Filter. The links in a theme menu location. Arguments: list<array{label: string, url: string, new_tab?: bool, children?: list<array>}> $items, string $location. */
    public const THEME_MENU_ITEMS = 'theme.menu_items';

    /** Filter. The search engine head of a public page before it is printed. Arguments: App\Core\Seo\SeoPage $page, string $context (entry, home, list, search). Return a SeoPage. */
    public const SEO_PAGE = 'seo.page';

    /**
     * @return array<string, string> constant name => hook name
     */
    public static function all(): array
    {
        /** @var array<string, string> $constants */
        $constants = (new ReflectionClass(self::class))->getConstants();

        return $constants;
    }
}
