# 09 Task list

67 tasks in 5 milestones. Work through them in order within each milestone (**task 0.17 comes before 0.11**). Tick a task in the same commit that completes it.

## How to use this list
1. Pick the next unchecked task.
2. Switch Claude Code to the model shown on the task with `/model`.
3. Use the prompt template below.
4. Write the tests in the task's **Backend tests** and **Frontend tests** lines ("n/a" means none needed on that side).
5. Commit directly to `main` (one commit per task); tick the task in that commit.

> Do task <number> from docs/09-tasks.md. Read the docs it relies on first. Write the backend and frontend tests listed under the task, run lint, static analysis and tests, and commit to main in one commit. Check RTL and dark mode for UI. Ask me before deviating from the docs.

## Which model for which work
| | Model | Use it for |
| --- | --- | --- |ؤ
| 🟢 | Haiku 5.5 | Boilerplate, config, simple screens that copy an existing pattern |
| 🔵 | Sonnet 5.5 | Everyday feature work: standard API endpoints, React screens, tests, docs |
| 🟣 | Opus 5.5 | Security, auth, data model, caching, cross-cutting architecture, anything hard to undo |
| 🟠 | Fable 5.2 | The few hardest design problems (block editor architecture, plugin system); use sparingly |
| 👤 | Human | Pilots and design work |

Have Opus 5.5 review any Sonnet or Haiku pull request that touches login, uploads or data migrations.

## Effort
| | Rough size | Typical shape |
| --- | --- | --- |
| **L** | Low: up to 1 day | Config, one simple screen or service, mostly following an existing pattern |
| **M** | Medium: 2-4 days | A full feature (API + screen + tests) or a focused cross-cutting piece |
| **H** | High: 1 week or more | Security-critical, architectural or many-part work; consider splitting into several pull requests |

## Overview
| Milestone | Timing | Tasks | Effort (L / M / H) | Done |
| --- | --- | --- | --- | --- |
| [M0 Foundations](#m0-foundations-weeks-1-3) | weeks 1-3 | 17 | 3 / 10 / 4 | 17/17 |
| [M1 Content core](#m1-content-core-weeks-4-9) | weeks 4-9 | 21 | 2 / 10 / 9 | 10/21 |
| [M2 Shared-hosting MVP](#m2-shared-hosting-mvp-weeks-10-13) | weeks 10-13 | 10 | 2 / 6 / 2 | 0/10 |
| [M3 v1.0](#m3-v10-weeks-14-20) | weeks 14-20 | 14 | 1 / 8 / 5 | 0/14 |
| [M4 Platform](#m4-platform-months-6-12-after-v10) | months 6-12, after v1.0 | 5 | 1 / 1 / 3 | 0/5 |

---

## M0 Foundations (weeks 1-3)

- [x] **0.1 Create project and repository** · 🟢 _Haiku 5.5_ · Effort **L**
  - New Laravel 13 app, PHP 8.3+, MySQL config, .env.example, README with setup steps, folder layout (app/Core, app/Modules, themes/, resources/admin)
  - SECURITY.md (private disclosure address, supported versions)
  - .gitignore covering .env, storage and build output
  - **Backend tests:** Pest smoke test: the app boots, `/` and the `/up` health route return 200, `.env` is not tracked by git
  - **Frontend tests:** n/a (no admin code yet)

- [x] **0.2 Code quality tooling** · 🟢 _Haiku 5.5_ · Effort **L**
  - Pint, Larastan (level 6), Pest
  - ESLint, Prettier, TypeScript strict
  - Pre-commit hooks
  - Composer/npm scripts for lint and test
  - ESLint `react/no-danger` as error
  - **Backend tests:** One sample Pest test proves `composer test` runs; Larastan level 6 passes on the skeleton
  - **Frontend tests:** One sample Vitest test proves `npm run test` runs; an ESLint fixture using `dangerouslySetInnerHTML` fails `react/no-danger`

- [x] **0.3 CI pipeline** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Workflow that runs lint, static analysis, Pest with a MySQL service, Vitest, and the Vite build on every PR
  - Caches dependencies
  - Security gates (composer audit, npm audit, gitleaks, licence check, forbidden-pattern greps) from docs/07
  - **Backend tests:** On a throwaway branch, confirm the pipeline fails on: a failing Pest test, a Pint/Larastan error, a vulnerable composer package, a dummy secret (gitleaks), a forbidden pattern (`{!! $request`, `$request->all()`)
  - **Frontend tests:** On the same branch, confirm it fails on: a failing Vitest test, an ESLint/typecheck error, a broken Vite build, a vulnerable npm package, a copyleft-licensed dependency

- [x] **0.4 Module kernel** · 🟣 _Opus 5.5_ · Effort **H**
  - Module loader: reads each module.json (name, version, requires, dependencies), registers its service provider, routes, migrations and permissions
  - Enable/disable
  - Modules table
  - **Backend tests:** Unit: module.json parsing and validation (missing fields, bad version), dependency resolution order, missing and circular dependency errors. Feature: enabling a module registers its provider, routes, migrations and permissions; a disabled module's routes return 404
  - **Frontend tests:** n/a (no UI in this task)

- [x] **0.5 Hooks and events registry** · 🟣 _Opus 5.5_ · Effort **M**
  - WordPress-style action()/filter() API on top of Laravel events, with priorities and tests
  - Documented list of core hook names
  - **Backend tests:** Unit: priority ordering, equal priorities keep registration order, filters chain and return the changed value, removing a hook, a listener exception does not swallow others. A test that every documented core hook name is fired somewhere
  - **Frontend tests:** n/a

- [x] **0.6 Settings system** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Typed settings groups stored in settings table, cached, with validation
  - Registry so modules add their own groups
  - **Backend tests:** Unit: casting per setting type, validation rejects bad values, defaults when unset. Feature: cache is cleared on update; a module-registered group appears in the registry
  - **Frontend tests:** n/a (screens come in 1.14)

- [x] **0.7 Authentication** · 🟣 _Opus 5.5_ · Effort **H**
  - Sanctum SPA cookie auth: CSRF cookie, login (email or mobile), logout, /me with permissions, password reset
  - Login rate limiting and cooldown (no permanent lock)
  - No user enumeration
  - Session regeneration, idle and absolute timeout
  - Password policy (12+ chars, local common-password list, 72-byte bcrypt limit)
  - Password-confirmation middleware (423)
  - Trusted proxies/hosts config
  - Activity log of logins
  - See docs/07 Authentication
  - **Backend tests:** Feature: login with email and with mobile; wrong password and unknown user give the same response (no enumeration); rate limit, cooldown and recovery; session ID regenerated on login; idle and absolute timeout; logout ends the session; CSRF required; password reset flow and token expiry; password policy (11 chars, >72 bytes, common password all rejected); password-confirm middleware returns 423; logins written to the activity log
  - **Frontend tests:** n/a (login screen comes with 0.11)

- [x] **0.8 Users, roles and permissions backend** · 🔵 _Sonnet 5.5_ · Effort **H**
  - Spatie/laravel-permission
  - Module.action permission naming
  - Policies
  - Users and roles API with filters and pagination
  - Seed Super Admin, Admin, Editor, Author roles
  - No privilege escalation (cannot grant what you lack, cannot edit higher roles, last Super Admin protected)
  - Route-walking permission-matrix test
  - **Backend tests:** Unit: each Policy per role. Feature: users and roles API CRUD, filters, pagination, 401/403/422; privilege escalation rejected (granting a permission you lack, editing a higher role, removing the last Super Admin); route-walking permission-matrix test; seeders create the four roles
  - **Frontend tests:** n/a (screens come in 0.15)

- [x] **0.9 Admin API foundation** · 🟣 _Opus 5.5_ · Effort **M**
  - /api/admin/v1 route group, response envelope, error format with machine codes, query-builder filters/sort/includes, pagination meta, 409 conflict handling, Scramble OpenAPI at /docs/api (permission-gated in production)
  - 401/419/423/429 error codes
  - Production errors never leak stack traces
  - **Backend tests:** Feature: envelope and pagination meta shape; error format and machine codes for 401, 403, 404, 409, 419, 422, 423, 429; unknown filter/sort/include fields rejected; with APP_DEBUG=false no stack trace in any error; `/docs/api` returns 403 without permission in production
  - **Frontend tests:** n/a

- [x] **0.10 TypeScript type generation** · 🔵 _Sonnet 5.5_ · Effort **L**
  - Laravel-data + typescript-transformer
  - Generate types/generated.ts
  - CI step that fails when generated types are out of date
  - **Backend tests:** A test (and the CI step) that runs `typescript:transform` and fails when the output differs from the committed `types/generated.ts`; check it fails after changing a Data class
  - **Frontend tests:** `npm run typecheck` compiles a small fixture that imports the generated types

- [x] **0.11 React admin shell** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Start from the shadcn-admin template (MIT, https://github.com/satnaing/shadcn-admin): Vite + React 19 + TS
  - TanStack Router with lazy routes
  - TanStack Query provider
  - Axios client with XSRF and 401/419 handling
  - Layout, sidebar, top bar, auth guard
  - Served from /admin by a Blade shell
  - **Backend tests:** Feature: `/admin` and deep links such as `/admin/users` serve the Blade shell with the Vite entry
  - **Frontend tests:** Vitest: Axios client sends `X-XSRF-TOKEN`; on 419 it refreshes the CSRF cookie and retries once; on 401 it sends the user to login; auth guard redirects guests and lets signed-in users through; sidebar shows only items the user has permission for

- [x] **0.12 Design system and RTL** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Adapt the template's RTL-ready shadcn/ui components to our design
  - Tailwind logical properties only
  - DirectionProvider
  - Self-hosted Vazirmatn
  - Light/dark tokens
  - Base components (Button, Input, Select, Dialog, Toast)
  - **Backend tests:** n/a
  - **Frontend tests:** Vitest: base components (Button, Input, Select, Dialog, Toast) render in RTL and LTR; DirectionProvider sets `dir`; Dialog traps focus and closes on Esc; theme toggle switches light/dark. Lint/grep check fails on physical classes (`ml-`, `mr-`, `pl-`, `pr-`, `left-`, `right-`) and on external font URLs in the build

- [x] **0.13 i18n, Jalali dates and Persian digits** · 🔵 _Sonnet 5.5_ · Effort **M**
  - I18next with fa and en
  - Date-fns-jalali helpers
  - JalaliDatePicker
  - Persian digit display with input accepting both digit sets
  - Backend morilog/jalali helpers
  - **Backend tests:** Unit: Jalali helpers convert known dates both ways (leap years, Nowruz boundary); stored timestamps stay UTC
  - **Frontend tests:** Vitest: Jalali format helpers; Persian digit display; inputs accept Persian and Latin digits and normalise them; JalaliDatePicker emits the right UTC date; a missing translation key falls back

- [x] **0.14 Shared DataTable and form kit** · 🔵 _Sonnet 5.5_ · Effort **H**
  - Extend the template's data table into a server-side DataTable (filter, sort, paginate, bulk actions, URL state) and FormField components wired to React Hook Form + Zod with server error mapping
  - **Backend tests:** n/a
  - **Frontend tests:** Vitest: DataTable keeps filter, sort and page in the URL and restores them; sends the right query params; row selection and bulk actions; empty, loading and error states. FormField shows Zod errors and maps server 422 errors to fields; submit is disabled while pending

- [x] **0.15 Users and roles screens** · 🟢 _Haiku 5.5_ · Effort **M**
  - List, create, edit users
  - Role editor with permission matrix
  - Profile page
  - Uses the DataTable and form kit
  - **Backend tests:** n/a (API covered in 0.8)
  - **Frontend tests:** Vitest: users list; create/edit form validation and server errors; role editor matrix toggles produce the right save payload; profile page; actions hidden without permission

- [x] **0.16 Default theme skeleton** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Themes/default with theme.json, base layout, header, footer, menu locations
  - Theme loader and view resolution order (child theme, theme, core)
  - **Backend tests:** Feature: theme.json parsing and validation; view resolution order (child theme, theme, core); menu locations registered; a broken theme falls back safely
  - **Frontend tests:** n/a (Blade only)

- [x] **0.17 Design key admin screens** · 👤 _Human designer (Opus 5.5 can draft mockups)_ · Effort **M**
  - Do this before 0.11
  - Mock up 5 screens on top of the shadcn-admin template (dashboard, list, editor, media library, settings) in RTL and dark mode, following the UX direction: calm and content-first, sidebar grouped by job, Ctrl+K search, the same list layout everywhere, distraction-free editor, action-focused dashboard

---

## M1 Content core (weeks 4-9)

- [x] **1.1 Content data model** · 🟣 _Opus 5.5_ · Effort **M**
  - Migrations and models for entries, taxonomies, terms, entry_term, with indexes
  - Soft deletes
  - Type, status and locale enums
  - Factories and seeders
  - **Backend tests:** Feature: migrations run up and down; soft delete and restore; factories create valid entries; slug unique per type and locale; relations and enum casts
  - **Frontend tests:** n/a

- [x] **1.2 Persian slug normalisation** · 🔵 _Sonnet 5.5_ · Effort **L**
  - Service that normalises Arabic/Persian letter variants, digits and ZWNJ, builds unique slugs per type and locale
  - Unit tests with real Persian titles
  - **Backend tests:** Unit (as listed above): ي/ی and ك/ک variants, Persian and Arabic digits, ZWNJ, spaces, punctuation, emoji, unique suffix per type and locale, maximum length
  - **Frontend tests:** n/a (slugs are built on the server)

- [x] **1.3 Entry actions and scheduling** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Actions to create, update, publish, schedule, unpublish, trash and restore
  - Events for each
  - Scheduled job that publishes due entries every minute
  - **Backend tests:** Unit: one test per Action; each Action fires its event; invalid transitions rejected (for example publishing a trashed entry). Feature: scheduled job publishes due entries, leaves future ones, and is safe to run twice
  - **Frontend tests:** n/a

- [x] **1.4 Entries admin API** · 🔵 _Sonnet 5.5_ · Effort **M**
  - CRUD endpoints with filters (type, status, author, term, date), search, sort, bulk actions, and 409 conflict when someone else saved first
  - Feature tests including permission-denied cases
  - **Backend tests:** Feature per endpoint: happy path, 422, 401, 403, 404, and 409 when the entry changed since it was loaded; an Author cannot edit another author's entry; each filter, search and sort; bulk actions with mixed permissions
  - **Frontend tests:** n/a

- [x] **1.5 Block editor architecture** · 🟠 _Fable 5.2_ · Effort **H**
  - Design the block JSON schema, versioning and migration of old block formats, the PHP + React block registry contract, and how themes override block views
  - Write it as an ADR and a reference implementation of 2 blocks
  - **Backend tests:** Unit: block schema validation; migration of an old block format to the current one; PHP registry rejects unknown and duplicate blocks; theme override of the two reference blocks' views
  - **Frontend tests:** Vitest: React registry registration; the two reference blocks round-trip (load JSON, edit, save valid JSON)

- [x] **1.6 MVP editor blocks (React)** · 🔵 _Sonnet 5.5_ · Effort **H**
  - Tiptap-based editor components for 12 blocks: heading, paragraph, image, gallery, video, button, columns, quote, HTML, FAQ, CTA, divider
  - RTL-correct toolbars
  - Keyboard shortcuts
  - **Backend tests:** n/a (renderers come in 1.7)
  - **Frontend tests:** Vitest per block: renders from JSON, edits produce valid block JSON, empty state; RTL toolbar; keyboard shortcuts; nesting inside columns; reordering blocks

- [x] **1.7 Block renderers and sanitisation** · 🟣 _Opus 5.5_ · Effort **H**
  - PHP renderers turning block JSON into HTML for each block
  - Allow-list HTML sanitiser (symfony/html-sanitizer, MIT)
  - URL scheme allow-list for links/buttons
  - Safe JSON-LD encoding
  - HTML block restricted to a permission and logged
  - Rendered-HTML cache
  - XSS test cases (script, event handlers, javascript: URLs, </script> in titles)
  - **Backend tests:** Unit: snapshot of each renderer's HTML; XSS cases (script tags, event handlers, `javascript:`/`data:`/`vbscript:` URLs in any case or encoding, `</script>` in titles inside JSON-LD); HTML block rejected without permission and logged; render cache hit, and cleared on save
  - **Frontend tests:** n/a

- [x] **1.8 Entry editor screen** · 🟣 _Opus 5.5_ · Effort **H**
  - Editor layout with sidebar (status, Jalali publish date, slug, terms, featured image, SEO panel), autosave every 30 s, unsaved-changes guard, preview in a new tab via a signed 30-minute URL (noindex, never cached)
  - **Backend tests:** Feature: signed preview URL works for 30 minutes; expired or tampered URL rejected; preview response is `noindex` and never cached; autosave saves a draft
  - **Frontend tests:** Vitest: autosave every 30 s with fake timers, skipped when nothing changed; unsaved-changes guard blocks navigation; 409 shows a conflict message; Jalali publish date is sent as UTC; sidebar fields bind to the form

- [x] **1.9 Pages and posts list screens** · 🟢 _Haiku 5.5_ · Effort **L**
  - DataTable screens for pages and posts with status tabs, filters, bulk publish/trash, and quick actions
  - **Backend tests:** n/a (API covered in 1.4)
  - **Frontend tests:** Vitest: status tabs set the filter; bulk publish/trash call the API and refresh the list; quick actions; actions hidden without permission

- [x] **1.10 Categories and tags** · 🔵 _Sonnet 5.5_ · Effort **M**
  - API and screens for taxonomies and terms
  - Nested category tree with drag-and-drop ordering
  - Term SEO fields
  - **Backend tests:** Feature: taxonomy and term CRUD with 401/403/422; moving a term under its own child is rejected; order is saved; deleting a parent; term SEO fields saved
  - **Frontend tests:** Vitest: tree renders nested terms; drag-and-drop and keyboard reorder send the right parent and order

- [ ] **1.11 Media library backend** · 🟣 _Opus 5.5_ · Effort **H**
  - Spatie/medialibrary setup
  - Upload with extension allow-list plus content-sniffed MIME check, always-blocked script extensions, double-extension check, random names, image re-encoding (strips EXIF/GPS), 40 MP pixel limit, SVG blocked by default, no-execute .htaccess in the public media folder
  - Chunk storage outside public with server-side size limits
  - Folders
  - Queued WebP and responsive conversions
  - Alt text and caption
  - API with search
  - **Backend tests:** Feature: allowed file accepted; disallowed extension, MIME mismatch (PHP inside a .jpg), double extension (`shell.php.jpg`), `.phtml`/`.phar` and SVG all rejected; image over 40 MP rejected; EXIF/GPS gone after re-encode; random stored names; chunks stored outside public, size limit enforced, stale chunks cleaned; `.htaccess` present in the media folder; conversions queued (`Queue::fake`); folders; search; 403 cases
  - **Frontend tests:** n/a (UI comes in 1.12)

- [ ] **1.12 Media library UI** · 🔵 _Sonnet 5.5_ · Effort **H**
  - Grid and list views, drag-and-drop and chunked upload with progress, folder tree, detail panel, crop, and a reusable MediaPicker dialog
  - **Backend tests:** n/a (API covered in 1.11)
  - **Frontend tests:** Vitest: chunked uploader splits files, shows progress, retries a failed chunk, rejects oversize files early; grid/list toggle; folder tree; detail panel saves alt text; MediaPicker returns the selected item(s); crop emits coordinates

- [ ] **1.13 Menus** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Menus and menu_items with links to entries or URLs
  - API
  - Drag-and-drop nested menu builder (dnd-kit)
  - Menu locations from the theme
  - **Backend tests:** Feature: menu CRUD with 401/403/422; nested items saved in order; item linked to a deleted entry handled; menu assigned to a theme location
  - **Frontend tests:** Vitest: builder nests, un-nests and reorders items and sends the right payload; add entry or URL item; URL validation

- [ ] **1.14 General settings screens** · 🟢 _Haiku 5.5_ · Effort **M**
  - Screens for site name, logo, favicon, contact info, social links, header/footer script injection (Admin-only `settings.scripts` permission, password confirmation, logged) and maintenance mode, generated from the settings registry
  - Secret settings write-only and encrypted
  - **Backend tests:** Feature: `settings.scripts` needs the permission and password confirmation (423) and each change is logged; secret settings encrypted at rest and never returned by the API; maintenance mode toggle; logo/favicon uploads follow the media rules
  - **Frontend tests:** Vitest: form generated from the registry for each field type; secret fields are write-only (empty with a "set" indicator); password prompt appears on 423

- [ ] **1.15 Public site rendering** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Routes and controllers for home, page, post, category, tag, author, archive, search and 404
  - Theme templates
  - Breadcrumbs
  - Pagination with 404 past the last page
  - **Backend tests:** Feature: each route returns 200 with the right template; drafts, scheduled and trashed entries are 404 for guests; page past the last one is 404; breadcrumbs; search terms escaped in output; pages work without JavaScript
  - **Frontend tests:** n/a (Blade only)

- [ ] **1.16 SEO module** · 🟣 _Opus 5.5_ · Effort **H**
  - Seo_meta table
  - <x-seo> component (title, description, canonical, robots, Open Graph)
  - JSON-LD builders for Organization, Article, BreadcrumbList, FAQ
  - SEO panel with Google preview in the editor
  - **Backend tests:** Unit: `<x-seo>` output (title, description, canonical, robots, Open Graph); JSON-LD builders produce valid, safely escaped JSON; fallbacks when fields are empty; noindex respected
  - **Frontend tests:** Vitest: SEO panel binds fields; Google preview truncates title and description; length counters

- [ ] **1.17 Redirects and 404 log** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Redirect manager (301/302) checked before 404
  - Automatic redirect when a slug changes
  - 404 log with one-click "create redirect"
  - CSV import
  - **Backend tests:** Feature: redirect checked before 404; 301 and 302; slug change creates a redirect; loops and chains prevented; 404s logged (throttled); create redirect from a log row; CSV import with good and bad rows
  - **Frontend tests:** Vitest: redirect form validation; "create redirect" prefilled from the 404 log; CSV import result shown

- [ ] **1.18 Sitemaps and robots.txt** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Queued job building a sitemap index and 50,000-URL chunks as static files on publish
  - Robots.txt editor in settings
  - **Backend tests:** Feature: job builds the index and chunks (small chunk size in the test); drafts and noindex entries excluded; job queued on publish (`Queue::fake`); `robots.txt` served from settings
  - **Frontend tests:** n/a (robots editor uses the 1.14 settings screen)

- [ ] **1.19 Guest page cache** · 🟣 _Opus 5.5_ · Effort **H**
  - Full-page cache for visitors who are not logged in
  - Event-driven invalidation of the entry, its terms, archives and home page
  - Works with file and Redis cache drivers
  - Caches only guest GET 200 responses without Set-Cookie or CSRF tokens
  - Cache key from validated host + path + allow-listed query params (no cache poisoning)
  - **Backend tests:** Feature: guest GET 200 is cached; signed-in users, POST, non-200, responses with Set-Cookie or a CSRF token are not; publishing or updating clears the entry, its terms, archives and home; unknown query params and a spoofed Host do not create new cache keys; runs with both file and Redis drivers
  - **Frontend tests:** n/a

- [ ] **1.20 Alpha: build our company site** · 👤 _Human (Sonnet 5.5 for fixes)_ · Effort **H**
  - Build and run our own website on the CMS
  - Log every bug and missing feature as tasks

- [ ] **1.21 Action-focused dashboard** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Do this before 1.20
  - Dashboard as designed in 0.17 (docs/05, Approved designs): greeting with the Jalali date, quick actions, continue-writing drafts, items that need the user, scheduled posts, site health, quick draft
  - Dashboard widget registry so modules add cards; each card checks its own permission
  - Add content search (entries, pages, media) to the Ctrl+K command palette
  - **Backend tests:** Feature: dashboard endpoint returns only what the user may see; quick draft creates a draft with 401/403/422 cases; no N+1 queries
  - **Frontend tests:** Vitest: cards render from the registry and hide without permission; empty states; quick draft validation and save; palette shows matching entries and opens them

---

## M2 Shared-hosting MVP (weeks 10-13)

- [ ] **2.1 Web installer** · 🟣 _Opus 5.5_ · Effort **H**
  - Browser-based installer: PHP version and extension checks, folder permissions, database connection test, writes .env (0640, APP_DEBUG=false, new APP_KEY), runs migrations, creates the first admin
  - Requires a one-time setup token from storage
  - Refuses to finish if .env, logs or composer.json are web-readable
  - Locks itself after success (routes return 404)
  - **Backend tests:** Feature: failed PHP/extension/permission checks block install; bad DB credentials reported; `.env` written with 0640, `APP_DEBUG=false` and a new key; missing or wrong setup token rejected; install refuses to finish when `.env`, logs or `composer.json` are web-readable (HTTP faked); after success all installer routes return 404
  - **Frontend tests:** n/a (Blade screens)

- [ ] **2.2 Release packaging** · 🔵 _Sonnet 5.5_ · Effort **M**
  - CI job that builds assets, runs composer install --no-dev, and produces a versioned zip (with vendor and public/build, without .env/tests/dev tools) plus SHA-256 checksum and Ed25519 signature on every tag
  - **Backend tests:** CI check that the zip contains `vendor` and `public/build` and has no `.env`, tests, `node_modules`, `.git` or dev tools; checksum and Ed25519 signature verify with the public key
  - **Frontend tests:** n/a

- [ ] **2.3 cPanel cron and queue setup** · 🟢 _Haiku 5.5_ · Effort **L**
  - Scheduler entry that runs queue:work --stop-when-empty --max-time=50 each minute
  - Health check that warns in the admin when cron is not running
  - Step-by-step cPanel guide
  - **Backend tests:** Feature: scheduler registers `queue:work --stop-when-empty --max-time=50`; health check reports cron as down when the last heartbeat is too old
  - **Frontend tests:** Vitest: admin shows the cron warning when the health API reports it

- [ ] **2.4 Performance pass** · 🟣 _Opus 5.5_ · Effort **M**
  - Add missing indexes, remove N+1 queries, enable preventLazyLoading in tests, measure TTFB and query counts against the performance targets, Lighthouse 90+ on the default theme
  - **Backend tests:** `preventLazyLoading` on in the whole test suite; query-count assertions for home, post, archive and the main admin list endpoints; TTFB measured against the targets
  - **Frontend tests:** Lighthouse CI run on the default theme fails below 90

- [ ] **2.5 Security hardening** · 🟣 _Opus 5.5_ · Effort **H**
  - Work through every point of the Security section in docs/07: security headers, admin CSP, HSTS toggle, upload-folder probe check, SSRF guard for server-side fetches, log redaction, data retention pruning, health-screen warnings (debug on, installer unlocked, no HTTPS)
  - Review all policies against the permission test matrix
  - Record accepted risks in an ADR
  - **Backend tests:** Feature: security headers on public and admin responses; admin CSP; HSTS only when enabled; SSRF guard blocks private, loopback and metadata IPs, including through redirects; passwords and tokens redacted in logs; retention pruning removes old rows; health warnings for debug on, installer unlocked, no HTTPS; all policies checked against the permission matrix
  - **Frontend tests:** Playwright smoke test that the admin loads under the real CSP (no inline scripts, no eval)

- [ ] **2.6 Activity log** · 🟢 _Haiku 5.5_ · Effort **L**
  - Spatie/activitylog on all admin writes
  - Activity screen with filters by user, module and date
  - **Backend tests:** Feature: every admin write creates an activity entry (user, module, changes); secret values never logged; activity API filters and 403
  - **Frontend tests:** Vitest: activity screen filters by user, module and date

- [ ] **2.7 Backups** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Spatie/laravel-backup for database and media
  - Scheduled and manual backups, AES-256 encrypted zips (password from env, not in the backup), stored on a non-public disk, download behind password confirmation and logged, off-site copy option, documented restore steps including APP_KEY
  - Restore tested in CI
  - **Backend tests:** Feature: backup created, encrypted and stored on a non-public disk; download needs password confirmation and is logged; 403 without permission; CI restores a backup into a fresh database
  - **Frontend tests:** Vitest: backup screen runs a manual backup; download asks for the password first

- [ ] **2.8 Persian and RTL polish** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Review every admin screen and the default theme in RTL
  - Fix mirrored icons, number formats, Jalali dates everywhere, and Persian copy
  - **Backend tests:** Feature: default theme pages have `dir="rtl"` and `lang="fa"` and show Jalali dates and Persian digits
  - **Frontend tests:** Lint check for physical left/right classes; Vitest that dates and numbers go through the shared formatters; Playwright screenshots of every admin screen in RTL, light and dark

- [ ] **2.9 End-to-end tests** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Playwright tests for login, create and publish a page, upload media, build a menu, edit SEO, create a redirect
  - Run in CI

- [ ] **2.10 Pilot on Iranian hosts** · 👤 _Human (Sonnet 5.5 for fixes)_ · Effort **M**
  - Install on at least 3 Iranian shared hosts
  - Record PHP extensions, upload limits and cron behaviour
  - Fix issues found

---

## M3 v1.0 (weeks 14-20)

- [ ] **3.1 Revisions** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Snapshot on every save, keep the last N per entry, side-by-side compare of blocks and fields, restore with one click
  - **Backend tests:** Unit: a revision on every save; only the last N kept; restore creates a new revision. Feature: revisions API with 401/403
  - **Frontend tests:** Vitest: compare view highlights changed blocks and fields; restore asks for confirmation

- [ ] **3.2 Custom content types** · 🟣 _Opus 5.5_ · Effort **H**
  - Code-defined types (fields, taxonomies, URL pattern, templates) that reuse entries, SEO, revisions and search
  - Admin screens generated automatically
  - **Backend tests:** Unit: type definition validation. Feature: a sample custom type gets CRUD API, permissions (403), URL routing, SEO, revisions and search
  - **Frontend tests:** Vitest: generated screens render each field type from a fixture schema

- [ ] **3.3 Reusable blocks and templates** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Save a group of blocks as a reusable block (edit once, update everywhere) and page templates to start new pages from
  - **Backend tests:** Feature: editing a reusable block updates every page using it and clears their render cache; deleting one that is in use; a new page from a template gets its blocks
  - **Frontend tests:** Vitest: save selected blocks as reusable, insert, detach; start a page from a template

- [ ] **3.4 Form builder** · 🔵 _Sonnet 5.5_ · Effort **H**
  - Form designer (fields, validation, layout), email notifications, submissions list with CSV export, honeypot and rate-limit spam protection without Google services
  - Pages with forms never cache a CSRF token
  - No visitor input in mail headers
  - CSV export escapes formula cells
  - Submissions pruned after the retention period
  - **Backend tests:** Feature: field validation rules; honeypot and rate limit stop spam; form pages never cache a CSRF token; newlines in name/email cannot inject mail headers; CSV export escapes cells starting with `=`, `+`, `-`, `@`; old submissions pruned; notifications queued (`Mail::fake`); 403
  - **Frontend tests:** Vitest: designer adds, reorders and configures fields; validation settings; preview

- [ ] **3.5 Site search** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Laravel Scout with the database driver and MySQL FULLTEXT
  - Persian normalisation on index and query
  - Search results page in the theme
  - **Backend tests:** Unit: the same Persian normalisation on index and query (ي/ی and ك/ک find each other). Feature: only published entries found; empty query; results page escapes the search term
  - **Frontend tests:** n/a (Blade results page)

- [ ] **3.6 Two-factor authentication** · 🟣 _Opus 5.5_ · Effort **H**
  - TOTP setup with QR code, recovery codes, enforcement per role (required for Admin by default), trusted-device option (signed, 30 days, revoked on password change)
  - Secrets encrypted
  - Single-use codes (no replay) and throttled attempts
  - Tests for bypass attempts
  - **Backend tests:** Feature: TOTP setup and verify; wrong codes throttled; a used code cannot be reused; recovery codes single-use; Admin blocked until 2FA is set up; trusted-device cookie signed, expires after 30 days, revoked on password change, tampered cookie rejected; secrets encrypted at rest; API calls after the password step but before 2FA are rejected
  - **Frontend tests:** Vitest: setup screen (QR, code entry, errors); recovery codes shown once; challenge screen

- [ ] **3.7 Schema-driven plugin screens** · 🟠 _Fable 5.2_ · Effort **H**
  - PHP API for plugins to declare resources, fields, columns, filters, actions and settings pages
  - Generic React renderer that builds those screens from the schema
  - One sample plugin
  - **Backend tests:** Unit: plugin schema validation. Feature: the sample plugin's resources get an API with policies and 403 tests
  - **Frontend tests:** Vitest: renderer builds list, form, filters and actions from a fixture schema; unknown field type shows a safe fallback

- [ ] **3.8 Theme settings and child themes** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Theme settings schema in theme.json (colours, fonts, header style) with an admin screen
  - Child themes that override single views
  - **Backend tests:** Feature: theme settings validated against the schema and output safely escaped; a child theme overrides one view and falls back for the rest
  - **Frontend tests:** Vitest: theme settings screen generated from the schema

- [ ] **3.9 In-app updater** · 🟣 _Opus 5.5_ · Effort **H**
  - Check for new releases over HTTPS, verify the Ed25519 signature (public key shipped in the app) and checksum, back up first, safe zip extraction (no absolute paths, .., symlinks
  - Size and entry limits) into a staging folder, put the site in maintenance mode, swap files, run migrations, roll back on failure
  - Password confirmation required
  - **Backend tests:** Unit: signature check (valid, tampered zip, wrong key); checksum mismatch; extraction rejects absolute paths, `..`, symlinks, too many entries and oversize files. Feature (HTTP faked): backup taken first; maintenance mode on during the swap; a failing migration rolls the files back; password confirmation required; 403
  - **Frontend tests:** Vitest: update screen states (available, in progress, failed and rolled back)

- [ ] **3.10 System tools screen** · 🟢 _Haiku 5.5_ · Effort **L**
  - System health (PHP version, extensions, cron, queue, disk), cache clear, logs viewer (`system.logs` permission, secrets redacted)
  - Security warnings from docs/07
  - **Backend tests:** Feature: health endpoint values; cache clear; logs viewer needs `system.logs` and redacts secrets; 403
  - **Frontend tests:** Vitest: health and logs screens; security warnings shown

- [ ] **3.11 Developer documentation** · 🔵 _Sonnet 5.5_ · Effort **M**
  - How to build a module, a theme and a block
  - Hooks reference
  - Admin API guide linking to the generated OpenAPI docs
  - **Backend tests:** The example module, theme and block from the guide live in the repo as fixtures and their tests run in CI
  - **Frontend tests:** n/a

- [ ] **3.12 Persian user guide** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Step-by-step guide for editors: install, pages, posts, media, menus, SEO, forms, users, backups, with screenshots

- [ ] **3.13 Accessibility and admin performance pass** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Keyboard and screen-reader check of all admin screens (WCAG 2.1 AA target)
  - Bundle-size budget of about 250 KB gzipped enforced in CI
  - **Backend tests:** n/a
  - **Frontend tests:** Vitest keyboard tests for dialogs, menus, DataTable and the editor; labels and focus order; CI fails when the initial admin bundle is over about 250 KB gzipped

- [ ] **3.14 v1.0 release** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Security review against docs/07 (Opus 5.5, external pentest if budget allows) with all findings fixed or recorded
  - Full regression test, changelog, tag, signed release zip, upgrade test from the beta version
  - **Backend tests:** Full Pest suite; upgrade test that migrates a beta database and media to v1.0
  - **Frontend tests:** Full Vitest and Playwright suites against the release build

---

## M4 Platform (months 6-12, after v1.0)

- [ ] **4.1 Multilingual content** · 🟣 _Opus 5.5_ · Effort **H**
  - Per-locale translations of entries, terms and menus
  - Language switcher
  - Hreflang tags
  - Translated slugs
  - **Backend tests:** Feature: translations linked per locale; slugs unique per locale; hreflang tags correct and reciprocal; fallback locale; sitemaps list alternates
  - **Frontend tests:** Vitest: language switcher in the editor; create a translation from an entry

- [ ] **4.2 Public headless API v1** · 🔵 _Sonnet 5.5_ · Effort **M**
  - Read-only, versioned content API with hashed, scoped, expiring API tokens, caching and rate limits, for apps and other frontends
  - Never exposes drafts or private fields
  - **Backend tests:** Feature: tokens hashed at rest; scopes enforced; expired and revoked tokens rejected; 429 on rate limit; drafts and private fields never returned; cache headers; versioned routes
  - **Frontend tests:** n/a

- [ ] **4.3 Plugin UI bundles** · 🟠 _Fable 5.2_ · Effort **H**
  - Let plugins ship pre-built React modules that share the host's React and component library through an import map
  - Versioned plugin SDK
  - **Backend tests:** Feature: plugin bundle manifest validated; bundles served only for enabled plugins
  - **Frontend tests:** Vitest: import map shares one React instance; SDK version mismatch shows an error; a crashing plugin bundle is caught by an error boundary

- [ ] **4.4 Meilisearch support** · 🔵 _Sonnet 5.5_ · Effort **L**
  - Scout driver switch to Meilisearch with Persian-friendly settings
  - Admin option to choose the engine
  - **Backend tests:** Feature: engine switch indexes and searches with Meilisearch (test container); Persian settings applied; falls back to the database driver when Meilisearch is down
  - **Frontend tests:** Vitest: engine option in settings

- [ ] **4.5 Multi-tenant hosting mode** · 🟠 _Fable 5.2_ · Effort **H**
  - Run many client sites from one installation on our VPS platform: tenant isolation, per-tenant storage and cache, provisioning
  - **Backend tests:** Feature: tenant A cannot read tenant B's data, files or cache keys; provisioning creates a tenant's database and storage; requests routed by host
  - **Frontend tests:** n/a
