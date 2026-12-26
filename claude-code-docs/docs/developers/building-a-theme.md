# Build a theme

A theme is a folder holding Blade views and ready-made assets. Your own themes go in `extensions/themes/`, which core updates never touch; `themes/` holds the core's. It contains no business logic. A theme runs with full application privileges (Blade is PHP).

## Start with a child theme

A child theme holds only what differs from its parent, so core and parent updates keep reaching you.

```
extensions/themes/my-site/
├── theme.json
├── views/partials/footer.blade.php     overrides the parent's file
└── assets/css/theme.css                replaces the parent's whole file
```

```json
{ "name": "My site", "version": "1.0.0", "parent": "default" }
```

A parent cannot itself be a child theme. Views are looked up in the child, then the parent, then the core views in `resources/views/theme`.

## theme.json

| Key | Rule |
| --- | --- |
| `name` | Required, at most 100 characters |
| `version` | Required, semantic version. It is added to asset URLs, so raise it when assets change |
| `description` | Optional, at most 500 characters |
| `parent` | Optional, folder name of the parent theme |
| `requires.core` | Optional version constraint |
| `menu_locations` | Optional, `key => label`. Editors assign menus to these |
| `settings` | Optional, at most 50 (below) |
| `supports.blocks` | Optional list of block names |

The folder name is the theme's id: lower-case letters, digits and dashes. A theme that is broken or incompatible is logged and the fallback theme is used, so the site stays up.

## Views

| View | Shows |
| --- | --- |
| `layouts/base` | The page frame |
| `home` | Latest posts |
| `entry` | A page, post or custom-type entry |
| `entry-<type>` | One content type's entries |
| `templates/<name>` | Entries whose template is `<name>` |
| `archive`, `archive-<type>` | Blog, category, tag, author, date and type lists |
| `search`, `404`, `maintenance` | As named |
| `partials/*` | `header`, `footer`, `breadcrumbs`, `pagination`, `entry-list`, `entry-card`, `search-form` |
| `blocks/<name>` | One block's HTML (a slash in the name becomes a folder) |

Copy the core view you want to change from `resources/views/theme` and edit it. The comment at the top of each core view lists the variables it receives.

## What every view gets

`$theme`:

| Call | Result |
| --- | --- |
| `$theme->asset('css/theme.css')` | URL of the asset from the child or parent, or `null` |
| `$theme->menu('primary')` | Links: `label`, `url`, `new_tab`, `children` (three levels) |
| `$theme->setting('key')` | The value of a theme setting |
| `$theme->lang()`, `$theme->direction()` | Language and `rtl` / `ltr` |
| `$theme->url('/blog')` | The address of a path in the language of the page (`/ar/blog` on an Arabic page) |
| `$theme->languages()` | The language switcher's links: `code`, `label`, `url`, `direction`, `current`, `translated`. Empty on a one-language site |
| `$theme->year()` | This year (Jalali with Persian digits in Persian) |
| `$theme->digits($value)` | The value with Persian digits on a Persian page |
| `$theme->telUrl($phone)` | A `tel:` link for a typed phone number, or `null` |
| `$theme->head()`, `$theme->footer()` | Required, see below |

`$site` holds `name`, `tagline`, `logo` (an image or `null`) and the favicon URL.

## A layout

```blade
<!doctype html>
<html lang="{{ $theme->lang() }}" dir="{{ $theme->direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :page="$seo ?? null" />
    @if ($stylesheet = $theme->asset('css/theme.css'))
        <link rel="stylesheet" href="{{ $stylesheet }}">
    @endif
    @stack('head')
    {{ $theme->head() }}
</head>
<body>
    @include('theme::partials.header')
    <main id="content">@yield('content')</main>
    @include('theme::partials.footer')
    {{ $theme->footer() }}
</body>
</html>
```

- `<x-seo />` prints the title, description, canonical, robots, social tags and structured data. Do not add your own `<title>`.
- `$theme->head()` goes after your stylesheet: it prints changed colours, the favicon and the site's header code.
- `$theme->footer()` prints the site's footer code.

## Forms

The `form` block draws `theme::partials.form`, and a send without JavaScript ends on `theme::form`. Override either, or just style the `form__*` classes. Keep `$publicForm->hiddenFields()` inside the form: a post without it is refused. Every form also asks a **security question** (a small sum in Persian, on unless the editor turns it off): draw `$publicForm->captchaFields()`, or your own markup from `$publicForm->captcha()` (`expression`, `token`): a hidden `_captcha` field with the token and a text input `_answer`. A post without a right answer is refused. When you send with a script, the JSON answer (success or 422) carries a new `captcha` with `expression` and `token`: put them in the form, because each question works once. To send with a script, post the form's `FormData` with `Accept: application/json` and show the `message` of the answer.

## Settings editors can change

```json
"settings": {
    "accent_color": { "type": "color", "label": "رنگ اصلی", "default": "#0f766e", "css": "--accent", "scheme": "light" },
    "header_style": { "type": "select", "label": "سربرگ", "default": "inline", "options": { "inline": "یک ردیف", "centered": "وسط‌چین" } },
    "sticky_header": { "type": "boolean", "label": "سربرگ ثابت", "default": false },
    "footer_text": { "type": "text", "label": "متن پایین صفحه", "default": "" }
}
```

Types are `color`, `select`, `text` (at most 300 characters) and `boolean`. A colour with `css` is printed as that CSS variable; `scheme` limits it to `light` or `dark`. Child themes inherit the parent's settings and may redeclare them.

## More than one language

A site can add Arabic and English to its main language ([ADR 0020](../adr/0020-multilingual-content.md)). To be ready for it:

- Put `lang` and `dir` on `<html>` from `$theme->lang()` and `$theme->direction()`, and use logical CSS properties.
- Link with `$theme->url('/blog')`, never `/blog` or `url('/blog')`.
- Write fixed texts with `__()`.
- Include `theme::partials.languages` in the header, or draw `$theme->languages()` yourself. It prints nothing on a one-language site.
- To translate a text setting, declare a second one with the language at the end: `footer_text` and `footer_text_en`. `$theme->setting('footer_text')` then returns the English one on English pages when it is filled.

## Assets

Put built files in `assets/`. They are served from `public/themes/<theme>/` after:

```bash
php artisan theme:publish            # the active theme and its parent
php artisan theme:publish my-site
php artisan page-cache:clear         # after changing views or assets
```

## Rules

- Public pages work with no JavaScript.
- No CDNs or remote fonts: ship the files with their licence.
- No session, `auth()` or `@csrf` in public views: they are cached for guests.
- Print values with `{{ }}`. Do not use `{!! !!}` on content.
- Use logical CSS properties so right-to-left works, and support `prefers-color-scheme: dark`.

## Activate it

Choose it on the admin's theme screen (needs `themes.manage`), or set `WALNUT_THEME=my-site` in `.env`. A theme chosen in the admin wins over `.env`.
