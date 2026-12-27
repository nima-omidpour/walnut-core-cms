# 01 Product scope

## Vision
A Persian-first, WordPress-like CMS on Laravel that installs on cheap shared hosting and grows with the business. It has a React admin panel and a fast, SEO-ready Blade website. Version 1 targets any content website: company sites, blogs, portfolios and landing pages. New site types (such as a store) are added later as separate modules without changing the core.

## Who it serves
- **Site owners and editors** (non-technical): manage pages, posts, media, menus and SEO without a developer.
- **Our team and agencies** (developers): build client sites quickly with themes, blocks and modules.
- **Visitors**: fast, mobile-friendly, right-to-left pages that rank well on Google.

## Product principles
1. Runs on PHP shared hosting with no Node.js on the server; scales to a VPS without code changes.
2. Persian and RTL are first-class (Jalali dates in the UI, Persian digits, Arabic/Persian character normalisation) and a site can add Arabic and English next to its main language (ADR 0020).
3. SEO is built in, not a plugin.
4. No runtime dependency on foreign services (fonts, CDNs, captcha, analytics are self-hosted or domestic).
5. Everything an editor does goes through a versioned admin API, so the admin can be replaced and the API reused.
6. Permissive licences only (MIT, BSD, Apache 2.0) for every dependency.

## In scope for v1.0
Pages with a block editor, blog (posts, categories, tags), media library with image processing, menus, forms, users/roles/permissions, SEO toolkit, redirects, sitemaps, settings, themes, installer, backups, activity log, Persian/RTL.

## Out of scope for v1.0 (planned later)
Multisite, headless public API, plugin marketplace, drag-and-drop page builder, SaaS multi-tenancy, mobile app, and any online-store features. The core must stay ready for a store module (see `06-extensibility.md`).

## Core features and priority
MVP = minimum to replace WordPress for a company site and blog. P1 completes v1.0. P2 is after v1.

| Module | Feature | Priority |
| --- | --- | --- |
| Content | Pages with block editor (heading, text, image, gallery, video, button, columns, quote, HTML, FAQ, CTA) | MVP |
| Content | Blog posts, categories (nested), tags, authors, featured image, excerpt | MVP |
| Content | Draft / published / scheduled status, publish date, preview | MVP |
| Content | Revisions with restore and compare | P1 |
| Content | Custom content types (services, team, portfolio) defined in code with fields | P1 |
| Content | Reusable blocks and page templates | P1 |
| Media | Upload, folders, search, alt text, crop; automatic WebP and responsive sizes (queued) | MVP |
| Navigation | Menu builder (drag and drop, nested), multiple menu locations | MVP |
| Forms | Form builder (fields, validation, email notification, entries list, CSV export, spam protection without Google) | P1 |
| Users | Users, roles, granular permissions, profile, password reset | MVP |
| Users | Two-factor authentication (TOTP) | P1 |
| SEO | Meta title and description, canonical, robots, Open Graph, JSON-LD (Organization, Article, Breadcrumb, FAQ), live Google preview | MVP |
| SEO | Redirect manager (301/302, auto-redirect on slug change, 404 log) | MVP |
| SEO | XML sitemaps (index + chunks), robots.txt editor | MVP |
| Settings | Site name, logo, contact info, social links, script injection, maintenance mode | MVP |
| Appearance | Theme system (Blade), theme settings (colours, fonts, header/footer options) | MVP |
| System | Web installer for cPanel (requirements check, database setup, admin user) | MVP |
| System | Activity log, backups (database + media), cache clear, system health | P1 |
| System | One-click updater with migrations | P1 |
| Localisation | Persian/RTL admin and site, Jalali dates, Persian digits, character normalisation | MVP |
| Localisation | Multilingual content (per-locale translations, ADR 0020) | P1 |
| Localisation | Optional automatic translation by an AI service the owner chooses (ADR 0021) | P2 |
| Search | Site search (MySQL FULLTEXT through Laravel Scout database driver) | P1 |
| Extensibility | Modules/plugins with hooks, admin menu entries, settings pages | P1 |
| API | Public headless content API (read-only, versioned) | P2 |
| Platform | Multisite / multi-tenant mode | P2 |
