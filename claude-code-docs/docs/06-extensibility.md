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
| Custom content types | Declare type, fields, taxonomies and URL pattern in code |
| Settings registry | Typed settings groups with auto-generated settings screens |
| Permissions registry | Plugins declare their own `module.action` permissions |

## Themes
- A theme is a folder with `theme.json` (name, version, settings schema, menu locations, supported blocks), Blade layouts and partials, block view overrides and pre-built assets.
- Child themes override individual views. Theme settings (colours, fonts, header style) are editable in the admin without code.
- Themes contain no business logic; logic belongs in modules.
- Public templates (task 1.15; core versions in `resources/views/theme`, which a theme overrides by file name): `home` (latest posts), `entry` (page or post; an entry whose `template` is `x` uses `templates/x` when the theme has it), `archive` (blog, category, tag, author, date), `search`, `404`, `maintenance`, and the partials `breadcrumbs`, `pagination`, `entry-list`, `entry-card`, `search-form`. List data comes as `App\Core\Site\View\EntryCard` objects (plain text and URLs). Layouts print `<x-seo :page="$seo ?? null" />` in `<head>` in place of `<title>` (task 1.16: title, description, canonical, robots, Open Graph, Twitter card and one JSON-LD `@graph`; every public view gets `$seo`, an `App\Core\Seo\SeoPage`) and `{{ $theme->head() }}` at the end of `<head>` (favicon, header code) and `{{ $theme->footer() }}` before `</body>` (footer code). `$site` holds name, tagline, logo (a `MediaImage`) and the favicon URL.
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
