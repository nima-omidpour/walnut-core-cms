# 02 Architecture

One Laravel application with three entry points (public site, admin SPA, admin API) sharing one domain layer. The React admin is a static bundle served from `/admin`.

## Stack

### Backend
| Concern | Choice | Why |
| --- | --- | --- |
| Framework | Laravel 13, PHP 8.3+ | Mature, runs on shared hosting |
| Database | MySQL 8 / MariaDB 10.6+ | Available on every Iranian host |
| Auth | Laravel Sanctum (SPA cookie mode); password reset through Laravel's password broker; TOTP 2FA with pragmarx/google2fa and bacon/bacon-qr-code (no Fortify, ADR 0002 and 0015) | First-party; no tokens for our own SPA |
| Permissions | spatie/laravel-permission | Roles + granular permissions |
| Media | spatie/laravel-medialibrary + intervention/image | Conversions, responsive images |
| DTOs and TS types | spatie/laravel-data + typescript-transformer | One PHP class defines the API shape and generates React types |
| API filters | spatie/laravel-query-builder | Consistent filter/sort/include syntax |
| API docs | dedoc/scramble | OpenAPI generated from code |
| Activity log, backups, sitemaps | spatie/laravel-activitylog, laravel-backup, laravel-sitemap | Proven and small |
| Jalali dates | morilog/jalali | Standard in Iranian Laravel projects |
| Search | Laravel Scout (database driver now, Meilisearch later) | Swap engine by config |
| HTML sanitising | symfony/html-sanitizer (MIT) | Allow-list sanitiser; HTMLPurifier is LGPL and not allowed |
| Release/update signing | libsodium (Ed25519, built into PHP) | Updater and plugin zips are verified before extraction |
| Queue and cache | Database driver on shared hosting, Redis on a VPS | Same code, config switch |

### Admin frontend
React 19, TypeScript strict, Vite, started from the shadcn-admin template (https://github.com/satnaing/shadcn-admin, MIT, RTL-ready). TanStack Router, TanStack Query, TanStack Table, React Hook Form + Zod, shadcn/ui (Radix + Tailwind), Tiptap (open-source core only), dnd-kit, i18next, date-fns-jalali. Tests: Vitest, React Testing Library, Playwright.

## Key decisions and trade-offs
1. **React SPA, not Inertia.** Every admin action goes through `/api/admin/v1`, which later serves a mobile app, headless mode and new modules. Cost: we write API controllers and handle auth/CSRF explicitly.
2. **Blade for the public site.** Server-rendered HTML, zero JS by default, runs anywhere. A Next.js front end stays possible later through the API.
3. **Modular monolith, not microservices.** One deployable app with clear module boundaries.
4. **Block content stored as JSON** (a list of versioned blocks; text inside them is Tiptap JSON) and rendered to HTML by a Blade view per block type, which themes override. Rendered HTML is cached; JSON stays the source of truth so themes can change rendering (ADR 0007).
5. **Self-hosted everything:** fonts (Vazirmatn, OFL), icons (Lucide, ISC), captcha (honeypot/custom), no Google services at runtime.

## Request paths
1. **Visitor** to `example.com/{slug}` (or `/blog/{slug}`, an archive or search; URL list in docs/07): `SiteController`, the Site module's read-only actions (`app/Core/Site`), theme Blade view, HTML (full-page cached for guests).
2. **Editor** to `example.com/admin`: Blade shell loads the React bundle; React calls `/api/admin/v1/*` with the Sanctum session cookie and XSRF header; API controller calls the same Content actions.
3. **Background:** events (`EntryPublished`, `MediaUploaded`) trigger queued listeners (image conversions, cache purge, sitemap rebuild, search index).

## Layers (every module has the same shape)
| Layer | Contains | Rule |
| --- | --- | --- |
| Domain | Eloquent models, enums, value objects, domain events | No HTTP, no views |
| Application | Actions (`PublishEntry`, `UploadMedia`), queries, Data objects | All business rules live here |
| HTTP / Admin API | Thin controllers, form requests, API resources, policies | Calls actions; no logic |
| HTTP / Web | Public controllers, view models, theme rendering | Read-only; calls queries |
| Infrastructure | Storage, mail, SMS, search adapters behind interfaces | Swappable by config |

## Repository layout
```
app/
  Core/                 # the kernel and every built-in feature; always on
    Modules/ Hooks/ Settings/ Api/ Auth/ Users/ Themes/ I18n/
    Content/            # pages, posts, taxonomies, blocks, revisions
      Enums/  Models/  Actions/  Data/  Http/  Policies/
    Media/  Navigation/  Forms/  Seo/  System/   # as their tasks arrive
  Modules/              # optional modules only (a store, plugins); enabled per site
database/migrations/    # core migrations; an optional module keeps its own in Modules/<Name>/database
themes/
  default/              # Blade views, assets, theme.json
resources/admin/        # React + TS source (Vite)
  src/app/  src/modules/<module>/  src/components/  src/lib/api/  src/types/generated/
public/build/           # compiled admin + theme assets (included in release zip)
docs/adr/               # one short decision record per major decision
```
Built-in features live in `app/Core/<Feature>` because every site needs them: they cannot be disabled, and their tables must exist from the first install (modules only load once enabled in the `modules` table). `app/Modules` is for optional modules, such as a future store, that a site switches on (ADR 0001, ADR 0006). Each feature or module mirrors a folder in the admin's `resources/admin/src`.
