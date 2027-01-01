# 06 Extensibility: modules, hooks, themes, plugins

Plugins extend the backend with normal Laravel code and the admin mostly through PHP-declared schemas, because a compiled React admin cannot easily load arbitrary plugin UI on shared hosting.

## Plugin screens in two tiers
1. **Schema-driven screens (v1, covers most plugins).** A plugin declares resources, fields, table columns, filters, actions and settings pages in PHP. The API exposes the schema; generic React screens render it. No JavaScript in the plugin.
2. **Custom UI bundles (after v1).** A plugin ships a pre-built ES module that receives React and our component library from the host (import map / externals) and calls `registerAdminModule`. Version the plugin SDK carefully.

## Backend extension points
| Mechanism | Use |
| --- | --- |
| Module service provider + `module.json` (name, version, requires core version, dependencies) | Install, enable, disable, migrate, uninstall |
| Laravel events | React to core actions (`EntryPublished`, `UserRegistered`) |
| Hooks and filters registry | Change data before render or save (`filter('seo.title', fn)`), WordPress-style |
| Content block registry | Register new editor blocks: a `BlockType` with fields, version and migrations, and a Blade view themes can override; edited with the generic form, or a custom React editor in tier 2 (ADR 0007) |
| Custom content types | Declare type, fields, taxonomies, URL prefix and templates in code (task 3.2, ADR 0012; see below) |
| Settings registry | Typed settings groups with auto-generated settings screens |
| Permissions registry | Plugins declare their own `module.action` permissions |

## Where a site's own code lives (ADR 0018)
`app/Modules/` and `themes/` belong to the core. A site's modules go in `extensions/modules/<Name>/` (namespace `Extensions\<Name>`) and its themes in `extensions/themes/<slug>/`. Core updates never touch that folder, and the core repository ignores it.

## Custom content types (task 3.2, ADR 0012)
A module registers a type from its service provider's `register()`:

```php
$this->app->make(ContentTypeRegistry::class)->register(new ContentType(
    name: 'project', label: 'Portfolio', singularLabel: 'Project', prefix: 'portfolio',
    fields: [ContentField::text('client', 'Client', required: true), ContentField::date('completed_on', 'Completed on')],
    taxonomies: ['project_type'], templates: ['project-wide' => 'Wide'], icon: 'Briefcase',
));
```

- Entries live at `/{prefix}/{slug}`, the archive at `/{prefix}` (`archive: false` turns it off). The prefix may not be a reserved word or another type's prefix; a page cannot take it as its slug.
- Field types (`ContentField::text`, `textarea`, `number`, `boolean`, `select`, `url`, `date`, `media`, `list`, `reference`). Values are stored in `entries.fields`, checked by `PrepareEntryFields`; required fields only block publishing and scheduling.
- **Lists (ADR 0022):** `ContentField::list()` holds rows with fields of their own, edited as a table; `ContentField::reference()` chooses a row by its `id`. They are not in the view's `$fields`: read them from `$entry->fields`. See [Build a module](developers/building-a-module.md).
- **Groups (ADR 0023):** `groups: [new ContentFieldGroup('Place', ['venue', 'address'])]` shows those fields as a section in the middle of the editor; fields in no group stay in its side panel.
- **Warnings:** `ContentField::text(..., pattern: '...', warning: '...')` shows the warning beside a value unlike the pattern. It is advice for the editor; the value is saved all the same.
- **Picking a place (ADR 0024):** `ContentField::text('position', 'Position', map: VenueMap::class, fills: ['street'])` adds "Pick on the map" under the field. `VenueMap` implements `MapSource`: the map's pictures, and what is known about a place. The core names no map service. See [Build a module](developers/building-a-module.md).
- **Dashboard button:** `quickCreate: true` adds "New {type}" to the dashboard's quick actions.
- Taxonomies are rows: create them in a module migration (`insertOrIgnore` on `taxonomies` by `key`). A taxonomy a custom type lists is only offered to that type; pages and posts use the rest.
- Labels are source strings passed through `__()`; ship a `lang/fa.json` and call `loadJsonTranslationsFrom()` in `boot()`.
- Icons: a lucide name from the admin's list (`features/content-types/api.ts`); others show a generic icon.
- The admin builds the menu item, the list (`/admin/content/{type}`) and the editor's "Details" section from the type. Permissions are the shared `content.*` ones.
- When the module is switched off its entries stay in the database but leave the public site, sitemaps and search.
- `app/Modules/Portfolio` is a complete example, switched off: `php artisan module:enable Portfolio && php artisan migrate`.

## Content library (task 3.3, ADR 0013)
The core block `reusable` (`ReusableBlockType`) renders a reusable block of the library from its id. A theme overrides it with `blocks/reusable.blade.php` (the view gets `$html`, the rendered blocks). Page templates are data, not code. Modules that show entries' content use `BlockRenderer`/`RenderEntryContent`, which handle the reference; code that reads `entries.content` directly sees only `{ ref }`.

## Themes
- A theme is a folder with `theme.json` (name, version, settings schema, menu locations, supported blocks), Blade layouts and partials, block view overrides and pre-built assets.
- Child themes override individual views. Theme settings (colours, fonts, header style) are editable in the admin without code (ADR 0016).
- **Child theme:** a folder `themes/<name>` with a `theme.json` naming its `parent`, and only the files it changes, at the same paths as in the parent (for example `views/partials/footer.blade.php`). Everything else comes from the parent, then the core. An asset with the parent's path (`assets/css/theme.css`) replaces the parent's whole file.

  ```json
  { "name": "My child theme", "version": "1.0.0", "parent": "default" }
  ```

- **Theme settings:** declared under `settings` in `theme.json`; types `color`, `select`, `text`, `boolean`. Templates read them with `$theme->setting('key')`; a colour with `"css": "--accent"` (and optionally `"scheme": "light"` or `"dark"`) is printed as that CSS variable by `$theme->head()`, which every layout must call after its stylesheet.

  ```json
  "settings": {
      "accent_color": { "type": "color", "label": "رنگ اصلی", "default": "#0f766e", "css": "--accent", "scheme": "light" },
      "header_style": { "type": "select", "label": "سربرگ", "default": "inline", "options": { "inline": "یک ردیف", "centered": "وسط‌چین" } }
  }
  ```
- **Languages (ADR 0020):** a theme builds its addresses with `$theme->url('/path')`, draws the switcher from `$theme->languages()` (`theme::partials.languages`), and writes its fixed texts with `__()`. A module registers public routes inside `SiteRoutes::localized()` and builds addresses with `SiteUrl::to()`.
- Themes contain no business logic; logic belongs in modules.
- Public templates (task 1.15; core versions in `resources/views/theme`, which a theme overrides by file name): `home` (latest posts), `entry` (page, post or custom type; an entry whose `template` is `x` uses `templates/x` when the theme has it, otherwise an entry of type `t` uses `entry-t` when the theme has it; the view gets `$type`, `$fields`, a list of `EntryFieldValue` (app/Core/Site/View) (label, plain text, URL or image, already formatted), and `$terms` grouped by taxonomy), `archive` (blog, category, tag, author, date, and a custom type's archive, which tries `archive-t` first and gets `$type`), `search`, `404`, `maintenance`, and the partials `breadcrumbs`, `pagination`, `entry-list`, `entry-card`, `search-form`. List data comes as `App\Core\Site\View\EntryCard` objects (plain text and URLs). Layouts print `<x-seo :page="$seo ?? null" />` in `<head>` in place of `<title>` (task 1.16: title, description, canonical, robots, Open Graph, Twitter card and one JSON-LD `@graph`; every public view gets `$seo`, an `App\Core\Seo\SeoPage`) and `{{ $theme->head() }}` at the end of `<head>` (favicon, header code) and `{{ $theme->footer() }}` before `</body>` (footer code). `$site` holds name, tagline, logo (a `MediaImage`) and the favicon URL.
- View resolution order: child theme, theme, core.
- Public pages are cached for guests (task 1.19). Theme views must not use the session, `auth()`, `@csrf` or ``: guests have no session on public routes. A module whose data appears on public pages adds tags while rendering (`App\Core\PageCache\PageCacheTags::add()`) and calls `PageCache::invalidate()` (or `flush()` for every page) after its data changes.

## Distribution (later)
Modules and themes installable as Composer packages or zip upload (zip upload is required for cPanel users without SSH), with checksum and publisher-signature validation and safe zip extraction.

Plugins and themes run with full application privileges (Blade is PHP); there is no sandbox. Installing one is equivalent to giving its author server access. Zip install therefore requires the `system.extensions` permission plus password confirmation, warns loudly for unsigned packages, and can be disabled per site (`CMS_ALLOW_EXTENSION_UPLOAD=false`). See `07-seo-performance-security.md`.

## Ready for future site types (such as a store)
v1.0 contains no commerce code, but the core guarantees a later module can turn a site into a store without changing the core:
- Modules bring their own tables, migrations, permissions, admin screens, settings and API endpoints, and can be enabled per site.
- Custom content types and taxonomies let a module define products and product categories that reuse slugs, SEO, media, revisions and search.
- Users already have a mobile number column, so customer accounts and SMS login can be added later.
- Events and hooks let a module react to core actions and add blocks, menu items and dashboard widgets. Dashboard widgets: implement `DashboardWidget` and register it in a service provider with `DashboardWidgets::register()`; the registry only offers it to users who hold its permission.
- Adapter interfaces (mail, SMS, storage, search) set the pattern a future module follows for its own services.
- Themes can add new templates and blocks for module pages without forking the theme.
- The admin API is versioned, so new modules add endpoints without breaking existing ones.
