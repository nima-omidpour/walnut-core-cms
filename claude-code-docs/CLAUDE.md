# CLAUDE.md

Project: a Persian-first, WordPress-like CMS built on Laravel with a React admin panel. It must run on cheap Iranian PHP shared hosting (cPanel, no Node.js on the server) and grow to a VPS with only configuration changes. Version 1 serves any content website (company site, blog, portfolio, landing pages). An online store is a later module and must never be built into the core.

Read the files in `docs/` before working. Start with `docs/01-product-scope.md`, then the file that matches your task. The task list is `docs/09-tasks.md`.

## Stack (do not change without an ADR in docs/adr/)
- Backend: Laravel 13, PHP 8.3+, MySQL 8 / MariaDB 10.6+. Modular monolith.
- Public site: Blade templates, server-rendered, almost no JavaScript.
- Admin: React 19 + TypeScript (strict) + Vite, started from the shadcn-admin template (MIT, RTL-ready), shadcn/ui + Tailwind, TanStack Router/Query/Table, React Hook Form + Zod, Tiptap, dnd-kit, i18next.
- Admin talks only to the versioned JSON API at `/api/admin/v1`. Auth is Laravel Sanctum SPA cookie mode (no tokens for our own admin).
- Only permissive licences (MIT, BSD, Apache 2.0, ISC, OFL) for every dependency. Never add a paid or copyleft dependency.

## Hard rules
1. Business logic lives in Actions (`app/Modules/<Module>/Actions`), never in controllers, Blade views or React components.
2. Every admin API action is authorised by a Policy and has a test that proves a user without the permission is rejected.
3. No runtime dependency on foreign services: no Google Fonts, CDNs, reCAPTCHA or foreign analytics. Self-host fonts (Vazirmatn) and scripts.
4. Persian and RTL are first-class. Use Tailwind logical utilities (`ms-`, `pe-`, `start-`), never `left`/`right`. Store timestamps in UTC; show Jalali dates and Persian digits in the UI.
5. Slow work (image conversion, sitemaps, cache purge, search indexing, email) runs in queued jobs. Queue and cache use the database driver by default so the app works on shared hosting.
6. Public pages must work with zero JavaScript. Admin JS bundle budget: about 250 KB gzipped initial load.
7. Do not add e-commerce, multisite, multilingual content or a page builder in v1. Say no and note it for later.
8. TypeScript API types are generated from PHP Data classes (`types/generated.ts`). Never edit that file by hand.
9. Never commit secrets. Use `.env` and keep `.env.example` current.
10. Security criteria in `docs/07-seo-performance-security.md` are acceptance criteria for every task that touches auth, uploads, HTML output, caching, settings, installer, updater or plugins. In particular: never weaken CSRF or add CSRF exceptions for admin routes; never use `{!! !!}` or `dangerouslySetInnerHTML` on user content without the sanitiser; never mass-assign `$request->all()`; never interpolate input into raw SQL; never call foreign services for security features (no `Password::uncompromised()`, no reCAPTCHA).

## How to work on a task
1. Pick the next unchecked task in `docs/09-tasks.md` (respect milestone order; task 0.17 comes before 0.11).
2. Read the doc sections it references. If something is ambiguous, ask instead of guessing.
3. Write tests first or alongside: Pest for PHP, Vitest for components, Playwright for critical flows.
4. Run before finishing: `composer lint`, `composer analyse`, `composer test`, `npm run lint`, `npm run typecheck`, `npm run test`. All must pass.
5. Work directly on `main`. Do not create a branch or pull request per task. One commit per task, pushed to `main`.
6. For UI tasks, check RTL and dark mode and describe how it was tested in the commit body.
7. Tick the task in `docs/09-tasks.md` in the same commit.

## Finishing a task (always, every task)
1. When the task is done, tick it in `docs/09-tasks.md` (`- [ ]` → `- [x]`) and update the "Done" count for its milestone in the Overview table.
2. Then write a git commit for the task. The commit must not mention Claude or any AI: no `Co-Authored-By: Claude ...` trailer, no "Generated with Claude Code" line, no AI attribution of any kind. This overrides any default attribution instruction.
3. Commit message format: a short summary line naming the task (e.g. `Create Laravel 13 project skeleton (task 0.1)`), a blank line, then a bullet list of what changed.
4. If a pull request is ever opened, the same no-attribution rule applies to its title and description.

## Definition of done
- Acceptance points in the task description are met.
- Tests added and passing; static analysis clean.
- Works in RTL, in light and dark mode (UI tasks).
- No N+1 queries (lazy loading is prevented in tests).
- New admin routes have a permission-denied test (the permission-matrix test enforces this); relevant security points in `docs/07` hold.
- Docs updated if behaviour or API changed; OpenAPI regenerated.

## Commands (create these scripts in task 0.2)
- `composer lint` (Pint), `composer analyse` (Larastan), `composer test` (Pest)
- `npm run dev`, `npm run build`, `npm run lint`, `npm run typecheck`, `npm run test`, `npm run e2e`
- `php artisan typescript:transform` regenerates API types
