# 09 Task list

66 tasks in 5 milestones. Work through them in order within each milestone (**task 0.17 comes before 0.11**). Tick a task in the same pull request that completes it.

## How to use this list
1. Pick the next unchecked task.
2. Switch Claude Code to the model shown on the task with `/model`.
3. Use the prompt template below.
4. Open one small pull request; tick the task in it.

> Do task <number> from docs/09-tasks.md. Read the docs it relies on first. Write tests, run lint, static analysis and tests, and open one small pull request with screenshots for UI. Ask me before deviating from the docs.

## Which model for which work
| | Model | Use it for |
| --- | --- | --- |
| 🟢 | Haiku 5.5 | Boilerplate, config, simple screens that copy an existing pattern |
| 🔵 | Sonnet 5.5 | Everyday feature work: standard API endpoints, React screens, tests, docs |
| 🟣 | Opus 5.5 | Security, auth, data model, caching, cross-cutting architecture, anything hard to undo |
| 🟠 | Fable 5.2 | The few hardest design problems (block editor architecture, plugin system); use sparingly |
| 👤 | Human | Pilots and design work |

Have Opus 5.5 review any Sonnet or Haiku pull request that touches login, uploads or data migrations.

## Overview
| Milestone | Timing | Tasks | Done |
| --- | --- | --- | --- |
| [M0 Foundations](#m0-foundations-weeks-1-3) | weeks 1-3 | 17 | 1/17 |
| [M1 Content core](#m1-content-core-weeks-4-9) | weeks 4-9 | 20 | 0/20 |
| [M2 Shared-hosting MVP](#m2-shared-hosting-mvp-weeks-10-13) | weeks 10-13 | 10 | 0/10 |
| [M3 v1.0](#m3-v10-weeks-14-20) | weeks 14-20 | 14 | 0/14 |
| [M4 Platform](#m4-platform-months-6-12-after-v10) | months 6-12, after v1.0 | 5 | 0/5 |

---

## M0 Foundations (weeks 1-3)

- [x] **0.1 Create project and repository** · 🟢 _Haiku 5.5_
  - New Laravel 13 app, PHP 8.3+, MySQL config, .env.example, README with setup steps, folder layout (app/Core, app/Modules, themes/, resources/admin)
  - SECURITY.md (private disclosure address, supported versions)
  - .gitignore covering .env, storage and build output

- [ ] **0.2 Code quality tooling** · 🟢 _Haiku 5.5_
  - Pint, Larastan (level 6), Pest
  - ESLint, Prettier, TypeScript strict
  - Pre-commit hooks
  - Composer/npm scripts for lint and test
  - ESLint `react/no-danger` as error

- [ ] **0.3 CI pipeline** · 🔵 _Sonnet 5.5_
  - Workflow that runs lint, static analysis, Pest with a MySQL service, Vitest, and the Vite build on every PR
  - Caches dependencies
  - Security gates (composer audit, npm audit, gitleaks, licence check, forbidden-pattern greps) from docs/07

- [ ] **0.4 Module kernel** · 🟣 _Opus 5.5_
  - Module loader: reads each module.json (name, version, requires, dependencies), registers its service provider, routes, migrations and permissions
  - Enable/disable
  - Modules table

- [ ] **0.5 Hooks and events registry** · 🟣 _Opus 5.5_
  - WordPress-style action()/filter() API on top of Laravel events, with priorities and tests
  - Documented list of core hook names

- [ ] **0.6 Settings system** · 🔵 _Sonnet 5.5_
  - Typed settings groups stored in settings table, cached, with validation
  - Registry so modules add their own groups

- [ ] **0.7 Authentication** · 🟣 _Opus 5.5_
  - Sanctum SPA cookie auth: CSRF cookie, login (email or mobile), logout, /me with permissions, password reset
  - Login rate limiting and cooldown (no permanent lock)
  - No user enumeration
  - Session regeneration, idle and absolute timeout
  - Password policy (12+ chars, local common-password list, 72-byte bcrypt limit)
  - Password-confirmation middleware (423)
  - Trusted proxies/hosts config
  - Activity log of logins
  - See docs/07 Authentication

- [ ] **0.8 Users, roles and permissions backend** · 🔵 _Sonnet 5.5_
  - Spatie/laravel-permission
  - Module.action permission naming
  - Policies
  - Users and roles API with filters and pagination
  - Seed Super Admin, Admin, Editor, Author roles
  - No privilege escalation (cannot grant what you lack, cannot edit higher roles, last Super Admin protected)
  - Route-walking permission-matrix test

- [ ] **0.9 Admin API foundation** · 🟣 _Opus 5.5_
  - /api/admin/v1 route group, response envelope, error format with machine codes, query-builder filters/sort/includes, pagination meta, 409 conflict handling, Scramble OpenAPI at /docs/api (permission-gated in production)
  - 401/419/423/429 error codes
  - Production errors never leak stack traces

- [ ] **0.10 TypeScript type generation** · 🔵 _Sonnet 5.5_
  - Laravel-data + typescript-transformer
  - Generate types/generated.ts
  - CI step that fails when generated types are out of date

- [ ] **0.11 React admin shell** · 🔵 _Sonnet 5.5_
  - Start from the shadcn-admin template (MIT, https://github.com/satnaing/shadcn-admin): Vite + React 19 + TS
  - TanStack Router with lazy routes
  - TanStack Query provider
  - Axios client with XSRF and 401/419 handling
  - Layout, sidebar, top bar, auth guard
  - Served from /admin by a Blade shell

- [ ] **0.12 Design system and RTL** · 🔵 _Sonnet 5.5_
  - Adapt the template's RTL-ready shadcn/ui components to our design
  - Tailwind logical properties only
  - DirectionProvider
  - Self-hosted Vazirmatn
  - Light/dark tokens
  - Base components (Button, Input, Select, Dialog, Toast)

- [ ] **0.13 i18n, Jalali dates and Persian digits** · 🔵 _Sonnet 5.5_
  - I18next with fa and en
  - Date-fns-jalali helpers
  - JalaliDatePicker
  - Persian digit display with input accepting both digit sets
  - Backend morilog/jalali helpers

- [ ] **0.14 Shared DataTable and form kit** · 🔵 _Sonnet 5.5_
  - Extend the template's data table into a server-side DataTable (filter, sort, paginate, bulk actions, URL state) and FormField components wired to React Hook Form + Zod with server error mapping

- [ ] **0.15 Users and roles screens** · 🟢 _Haiku 5.5_
  - List, create, edit users
  - Role editor with permission matrix
  - Profile page
  - Uses the DataTable and form kit

- [ ] **0.16 Default theme skeleton** · 🔵 _Sonnet 5.5_
  - Themes/default with theme.json, base layout, header, footer, menu locations
  - Theme loader and view resolution order (child theme, theme, core)

- [ ] **0.17 Design key admin screens** · 👤 _Human designer (Opus 5.5 can draft mockups)_
  - Do this before 0.11
  - Mock up 5 screens on top of the shadcn-admin template (dashboard, list, editor, media library, settings) in RTL and dark mode, following the UX direction: calm and content-first, sidebar grouped by job, Ctrl+K search, the same list layout everywhere, distraction-free editor, action-focused dashboard

---

## M1 Content core (weeks 4-9)

- [ ] **1.1 Content data model** · 🟣 _Opus 5.5_
  - Migrations and models for entries, taxonomies, terms, entry_term, with indexes
  - Soft deletes
  - Type, status and locale enums
  - Factories and seeders

- [ ] **1.2 Persian slug normalisation** · 🔵 _Sonnet 5.5_
  - Service that normalises Arabic/Persian letter variants, digits and ZWNJ, builds unique slugs per type and locale
  - Unit tests with real Persian titles

- [ ] **1.3 Entry actions and scheduling** · 🔵 _Sonnet 5.5_
  - Actions to create, update, publish, schedule, unpublish, trash and restore
  - Events for each
  - Scheduled job that publishes due entries every minute

- [ ] **1.4 Entries admin API** · 🔵 _Sonnet 5.5_
  - CRUD endpoints with filters (type, status, author, term, date), search, sort, bulk actions, and 409 conflict when someone else saved first
  - Feature tests including permission-denied cases

- [ ] **1.5 Block editor architecture** · 🟠 _Fable 5.2_
  - Design the block JSON schema, versioning and migration of old block formats, the PHP + React block registry contract, and how themes override block views
  - Write it as an ADR and a reference implementation of 2 blocks

- [ ] **1.6 MVP editor blocks (React)** · 🔵 _Sonnet 5.5_
  - Tiptap-based editor components for 12 blocks: heading, paragraph, image, gallery, video, button, columns, quote, HTML, FAQ, CTA, divider
  - RTL-correct toolbars
  - Keyboard shortcuts

- [ ] **1.7 Block renderers and sanitisation** · 🟣 _Opus 5.5_
  - PHP renderers turning block JSON into HTML for each block
  - Allow-list HTML sanitiser (symfony/html-sanitizer, MIT)
  - URL scheme allow-list for links/buttons
  - Safe JSON-LD encoding
  - HTML block restricted to a permission and logged
  - Rendered-HTML cache
  - XSS test cases (script, event handlers, javascript: URLs, </script> in titles)

- [ ] **1.8 Entry editor screen** · 🟣 _Opus 5.5_
  - Editor layout with sidebar (status, Jalali publish date, slug, terms, featured image, SEO panel), autosave every 30 s, unsaved-changes guard, preview in a new tab via a signed 30-minute URL (noindex, never cached)

- [ ] **1.9 Pages and posts list screens** · 🟢 _Haiku 5.5_
  - DataTable screens for pages and posts with status tabs, filters, bulk publish/trash, and quick actions

- [ ] **1.10 Categories and tags** · 🔵 _Sonnet 5.5_
  - API and screens for taxonomies and terms
  - Nested category tree with drag-and-drop ordering
  - Term SEO fields

- [ ] **1.11 Media library backend** · 🟣 _Opus 5.5_
  - Spatie/medialibrary setup
  - Upload with extension allow-list plus content-sniffed MIME check, always-blocked script extensions, double-extension check, random names, image re-encoding (strips EXIF/GPS), 40 MP pixel limit, SVG blocked by default, no-execute .htaccess in the public media folder
  - Chunk storage outside public with server-side size limits
  - Folders
  - Queued WebP and responsive conversions
  - Alt text and caption
  - API with search

- [ ] **1.12 Media library UI** · 🔵 _Sonnet 5.5_
  - Grid and list views, drag-and-drop and chunked upload with progress, folder tree, detail panel, crop, and a reusable MediaPicker dialog

- [ ] **1.13 Menus** · 🔵 _Sonnet 5.5_
  - Menus and menu_items with links to entries or URLs
  - API
  - Drag-and-drop nested menu builder (dnd-kit)
  - Menu locations from the theme

- [ ] **1.14 General settings screens** · 🟢 _Haiku 5.5_
  - Screens for site name, logo, favicon, contact info, social links, header/footer script injection (Admin-only `settings.scripts` permission, password confirmation, logged) and maintenance mode, generated from the settings registry
  - Secret settings write-only and encrypted

- [ ] **1.15 Public site rendering** · 🔵 _Sonnet 5.5_
  - Routes and controllers for home, page, post, category, tag, author, archive, search and 404
  - Theme templates
  - Breadcrumbs
  - Pagination with 404 past the last page

- [ ] **1.16 SEO module** · 🟣 _Opus 5.5_
  - Seo_meta table
  - <x-seo> component (title, description, canonical, robots, Open Graph)
  - JSON-LD builders for Organization, Article, BreadcrumbList, FAQ
  - SEO panel with Google preview in the editor

- [ ] **1.17 Redirects and 404 log** · 🔵 _Sonnet 5.5_
  - Redirect manager (301/302) checked before 404
  - Automatic redirect when a slug changes
  - 404 log with one-click "create redirect"
  - CSV import

- [ ] **1.18 Sitemaps and robots.txt** · 🔵 _Sonnet 5.5_
  - Queued job building a sitemap index and 50,000-URL chunks as static files on publish
  - Robots.txt editor in settings

- [ ] **1.19 Guest page cache** · 🟣 _Opus 5.5_
  - Full-page cache for visitors who are not logged in
  - Event-driven invalidation of the entry, its terms, archives and home page
  - Works with file and Redis cache drivers
  - Caches only guest GET 200 responses without Set-Cookie or CSRF tokens
  - Cache key from validated host + path + allow-listed query params (no cache poisoning)

- [ ] **1.20 Alpha: build our company site** · 👤 _Human (Sonnet 5.5 for fixes)_
  - Build and run our own website on the CMS
  - Log every bug and missing feature as tasks

---

## M2 Shared-hosting MVP (weeks 10-13)

- [ ] **2.1 Web installer** · 🟣 _Opus 5.5_
  - Browser-based installer: PHP version and extension checks, folder permissions, database connection test, writes .env (0640, APP_DEBUG=false, new APP_KEY), runs migrations, creates the first admin
  - Requires a one-time setup token from storage
  - Refuses to finish if .env, logs or composer.json are web-readable
  - Locks itself after success (routes return 404)

- [ ] **2.2 Release packaging** · 🔵 _Sonnet 5.5_
  - CI job that builds assets, runs composer install --no-dev, and produces a versioned zip (with vendor and public/build, without .env/tests/dev tools) plus SHA-256 checksum and Ed25519 signature on every tag

- [ ] **2.3 cPanel cron and queue setup** · 🟢 _Haiku 5.5_
  - Scheduler entry that runs queue:work --stop-when-empty --max-time=50 each minute
  - Health check that warns in the admin when cron is not running
  - Step-by-step cPanel guide

- [ ] **2.4 Performance pass** · 🟣 _Opus 5.5_
  - Add missing indexes, remove N+1 queries, enable preventLazyLoading in tests, measure TTFB and query counts against the performance targets, Lighthouse 90+ on the default theme

- [ ] **2.5 Security hardening** · 🟣 _Opus 5.5_
  - Work through every point of the Security section in docs/07: security headers, admin CSP, HSTS toggle, upload-folder probe check, SSRF guard for server-side fetches, log redaction, data retention pruning, health-screen warnings (debug on, installer unlocked, no HTTPS)
  - Review all policies against the permission test matrix
  - Record accepted risks in an ADR

- [ ] **2.6 Activity log** · 🟢 _Haiku 5.5_
  - Spatie/activitylog on all admin writes
  - Activity screen with filters by user, module and date

- [ ] **2.7 Backups** · 🔵 _Sonnet 5.5_
  - Spatie/laravel-backup for database and media
  - Scheduled and manual backups, AES-256 encrypted zips (password from env, not in the backup), stored on a non-public disk, download behind password confirmation and logged, off-site copy option, documented restore steps including APP_KEY
  - Restore tested in CI

- [ ] **2.8 Persian and RTL polish** · 🔵 _Sonnet 5.5_
  - Review every admin screen and the default theme in RTL
  - Fix mirrored icons, number formats, Jalali dates everywhere, and Persian copy

- [ ] **2.9 End-to-end tests** · 🔵 _Sonnet 5.5_
  - Playwright tests for login, create and publish a page, upload media, build a menu, edit SEO, create a redirect
  - Run in CI

- [ ] **2.10 Pilot on Iranian hosts** · 👤 _Human (Sonnet 5.5 for fixes)_
  - Install on at least 3 Iranian shared hosts
  - Record PHP extensions, upload limits and cron behaviour
  - Fix issues found

---

## M3 v1.0 (weeks 14-20)

- [ ] **3.1 Revisions** · 🔵 _Sonnet 5.5_
  - Snapshot on every save, keep the last N per entry, side-by-side compare of blocks and fields, restore with one click

- [ ] **3.2 Custom content types** · 🟣 _Opus 5.5_
  - Code-defined types (fields, taxonomies, URL pattern, templates) that reuse entries, SEO, revisions and search
  - Admin screens generated automatically

- [ ] **3.3 Reusable blocks and templates** · 🔵 _Sonnet 5.5_
  - Save a group of blocks as a reusable block (edit once, update everywhere) and page templates to start new pages from

- [ ] **3.4 Form builder** · 🔵 _Sonnet 5.5_
  - Form designer (fields, validation, layout), email notifications, submissions list with CSV export, honeypot and rate-limit spam protection without Google services
  - Pages with forms never cache a CSRF token
  - No visitor input in mail headers
  - CSV export escapes formula cells
  - Submissions pruned after the retention period

- [ ] **3.5 Site search** · 🔵 _Sonnet 5.5_
  - Laravel Scout with the database driver and MySQL FULLTEXT
  - Persian normalisation on index and query
  - Search results page in the theme

- [ ] **3.6 Two-factor authentication** · 🟣 _Opus 5.5_
  - TOTP setup with QR code, recovery codes, enforcement per role (required for Admin by default), trusted-device option (signed, 30 days, revoked on password change)
  - Secrets encrypted
  - Single-use codes (no replay) and throttled attempts
  - Tests for bypass attempts

- [ ] **3.7 Schema-driven plugin screens** · 🟠 _Fable 5.2_
  - PHP API for plugins to declare resources, fields, columns, filters, actions and settings pages
  - Generic React renderer that builds those screens from the schema
  - One sample plugin

- [ ] **3.8 Theme settings and child themes** · 🔵 _Sonnet 5.5_
  - Theme settings schema in theme.json (colours, fonts, header style) with an admin screen
  - Child themes that override single views

- [ ] **3.9 In-app updater** · 🟣 _Opus 5.5_
  - Check for new releases over HTTPS, verify the Ed25519 signature (public key shipped in the app) and checksum, back up first, safe zip extraction (no absolute paths, .., symlinks
  - Size and entry limits) into a staging folder, put the site in maintenance mode, swap files, run migrations, roll back on failure
  - Password confirmation required

- [ ] **3.10 System tools screen** · 🟢 _Haiku 5.5_
  - System health (PHP version, extensions, cron, queue, disk), cache clear, logs viewer (`system.logs` permission, secrets redacted)
  - Security warnings from docs/07

- [ ] **3.11 Developer documentation** · 🔵 _Sonnet 5.5_
  - How to build a module, a theme and a block
  - Hooks reference
  - Admin API guide linking to the generated OpenAPI docs

- [ ] **3.12 Persian user guide** · 🔵 _Sonnet 5.5_
  - Step-by-step guide for editors: install, pages, posts, media, menus, SEO, forms, users, backups, with screenshots

- [ ] **3.13 Accessibility and admin performance pass** · 🔵 _Sonnet 5.5_
  - Keyboard and screen-reader check of all admin screens (WCAG 2.1 AA target)
  - Bundle-size budget of about 250 KB gzipped enforced in CI

- [ ] **3.14 v1.0 release** · 🔵 _Sonnet 5.5_
  - Security review against docs/07 (Opus 5.5, external pentest if budget allows) with all findings fixed or recorded
  - Full regression test, changelog, tag, signed release zip, upgrade test from the beta version

---

## M4 Platform (months 6-12, after v1.0)

- [ ] **4.1 Multilingual content** · 🟣 _Opus 5.5_
  - Per-locale translations of entries, terms and menus
  - Language switcher
  - Hreflang tags
  - Translated slugs

- [ ] **4.2 Public headless API v1** · 🔵 _Sonnet 5.5_
  - Read-only, versioned content API with hashed, scoped, expiring API tokens, caching and rate limits, for apps and other frontends
  - Never exposes drafts or private fields

- [ ] **4.3 Plugin UI bundles** · 🟠 _Fable 5.2_
  - Let plugins ship pre-built React modules that share the host's React and component library through an import map
  - Versioned plugin SDK

- [ ] **4.4 Meilisearch support** · 🔵 _Sonnet 5.5_
  - Scout driver switch to Meilisearch with Persian-friendly settings
  - Admin option to choose the engine

- [ ] **4.5 Multi-tenant hosting mode** · 🟠 _Fable 5.2_
  - Run many client sites from one installation on our VPS platform: tenant isolation, per-tenant storage and cache, provisioning
