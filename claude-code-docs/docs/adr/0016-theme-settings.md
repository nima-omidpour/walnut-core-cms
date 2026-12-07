# 0016 Theme settings and choosing the theme

## Context
Task 3.8 asks for a settings schema in `theme.json` (colours, fonts, header style) with an admin screen, and child themes that override single views. ADR 0005 already resolves views as child theme, theme, core, and left three things to this task: validating `settings`, choosing the theme in the admin, and self-hosting a font for the public site.

## Decision
- **Schema** (`ThemeSetting`): `theme.json` `settings` is an object of key => `{ type, label, default, ... }`, at most 50.
  - `color`: `#rrggbb`. With `css` (a variable name such as `--accent`) the core prints it as that variable; `scheme` (`light` or `dark`) limits it to that colour scheme.
  - `select`: `options` as value => label.
  - `text`: up to 300 characters.
  - `boolean`.
  - An invalid declaration makes the theme invalid, like any other `theme.json` error.
- **Templates** read values with `$theme->setting('key')` and print them escaped. Themes still hold no logic.
- **CSS variables:** `$theme->head()` prints one `<style>` after the stylesheet, only for colours that differ from the parent theme's default (changed in the admin, or redeclared by a child), so an untouched theme prints nothing. Values are checked against the declaration when saved and again when read, so nothing else can reach the style element.
- **Child themes:** inherit the parent's settings and may add or redeclare them. Saved values belong to one theme folder; a child starts from the declared defaults.
- **Storage:** the `appearance` settings group (`theme`, `theme_settings`). It is marked `internal()`: the settings screen and API neither list nor save it, so values only pass through the appearance actions. Changes are logged and clear the page cache like any setting; settings values are also part of the rendered-HTML fingerprint.
- **Choosing the theme:** the saved `theme` wins over `WALNUT_THEME`; before installation, or when the database cannot be read, the configuration applies. A chosen theme that stops being usable falls back as in ADR 0005 and the screen says why. `ActivateTheme` checks the chain and publishes its assets before saving, so a failure leaves the current theme.
- **API** (`themes.manage`, Admin by default): `GET /appearance`, `PUT /appearance/theme`, `PATCH /appearance/settings` (`{ theme, values }`; null or the default forgets a value).
- **No installing:** the screen only lists folders already in `themes/`. Zip upload runs code and needs the controls in docs/07.
- **Default theme (0.2.0):** accent colour for light and dark, font (Vazirmatn or the device font), header layout, sticky header, footer text. Vazirmatn (SIL OFL 1.1, `assets/fonts/OFL.txt`) is served from the theme with `font-display: swap`.

## Consequences
- A chosen accent colour is not checked for contrast; a very light one can fail WCAG AA.
- The font adds about 110 KB on a first visit with the default setting.
- Assets changed on disk need `php artisan theme:publish` (and a new theme version for browser caches); activating a theme publishes them too.
- A new permission reaches existing installs' Super Admin through `php artisan permissions:sync`; grant it to Admin on the roles screen.
