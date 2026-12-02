# 0005 Theme loader

## Context
The public site is rendered by a theme (docs/06): a folder with `theme.json`, Blade views and pre-built assets, optionally a child of another theme. Task 0.16 adds the loader and the default theme. A broken theme must never take the site down, and hosting is shared (no build step, no SSH).

## Decision
- **Location and id:** themes live in `themes/<slug>` (config `walnut.themes.path`). The folder name is the id: lower-case letters, digits and dashes.
- **theme.json:** `name` and `version` (semver) are required. Optional: `description`, `parent` (another theme's folder), `requires.core` (version constraint, checked against `walnut.version`), `menu_locations` (key => label), `settings` (an object; its schema is validated in task 3.8), `supports.blocks` (list of block names). `ThemeManifest` reports every problem at once.
- **Views:** the active theme is registered as the `theme::` view namespace with the paths child theme, parent theme, core (`resources/views/theme`). Public pages render `view('theme::...')`. Only one level of parent is allowed, as in WordPress.
- **Choosing the theme:** `walnut.themes.active` (`WALNUT_THEME`, default `default`). The admin setting comes with the Appearance module (task 3.8).
- **Fallback:** a missing theme, invalid `theme.json`, incompatible `requires.core`, or unusable parent is logged as a warning and the `default` theme is used. If that fails too, an error is logged and the core views render on their own. The reasons are kept (`ThemeManager::problems()`) for the health screen.
- **Templates get** `$theme` (asset URLs, menus, language and direction, the footer year) and `$site` (site name and tagline from the general settings, or the app name before the database is ready). Themes hold no other logic.
- **Menus:** the active theme's `menu_locations` (a child inherits its parent's and may add or relabel) fill `MenuLocationRegistry`. Links come from the new `theme.menu_items` filter (docs/10), which the Navigation module will feed. The core drops links without text or with schemes other than `http(s)://`, `/`, `#`, `mailto:` and `tel:`.
- **Assets:** served by the web server, not PHP. `php artisan theme:publish` (also part of `composer setup`) copies `themes/<slug>/assets` to `public/themes/<slug>`, only static file types (CSS, JS, fonts, images), never symlinks or `.php`, and removes files the theme no longer has. `$theme->asset('css/theme.css')` returns the URL from the first theme in the chain that has the file, with `?v=<version>`; paths with `..` or absolute paths return null.
- **Default theme:** RTL-first, logical CSS properties only, light and dark through `prefers-color-scheme`, no JavaScript, skip link, menus left out when empty.

## Consequences
- `public/themes` is generated (git-ignored) and must be in the release zip; the release script runs `theme:publish` (task for the release pipeline).
- Theme files run with full app privileges (Blade is PHP); installing third-party themes needs the controls in docs/07 (zip upload task).
- The public theme uses Vazirmatn only if the visitor has it; self-hosting the font for the public site comes with theme settings (task 3.8), so the public site keeps loading no remote fonts.
