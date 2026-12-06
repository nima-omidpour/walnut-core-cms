# 0006 Content data model

## Context
Task 1.1 creates the tables every later content task builds on: entries (pages, posts, custom types), taxonomies, terms and the link between entries and terms (docs/03). docs/02 placed content in `app/Modules/Content`, but a module only loads once it is enabled in the `modules` table, so its tables would not exist on a fresh install.

## Decision
- **Location:** content is a built-in feature in `app/Core/Content`, like users, auth and themes, and its migrations are in `database/migrations`. `app/Modules` is kept for optional modules a site switches on (a store, plugins). docs/02 is updated to say so; media, menus, SEO, forms and system follow the same rule. (Decided with the project owner.)
- **One `entries` table** for every content type (docs/03). Columns: type, locale, title, slug, status, content (JSON blocks), fields (JSON custom-type fields), excerpt, author, parent, template, published_at, timestamps and soft deletes.
- **Enums** are PHP backed enums stored as strings: `EntryType` (page, post), `EntryStatus` (draft, pending, scheduled, published) and `Locale` (fa, en, in `App\Core\I18n`). Custom types declared by modules come with a content type registry, which replaces the `EntryType` cast.
- **Trash is a soft delete, not a status.** A trashed entry keeps its status and its slug, so restoring it brings it back exactly as it was.
- **Slugs** are unique per (type, locale), and up to 190 characters so the unique index fits MySQL's key size with utf8mb4. A trashed entry still holds its slug; the slug service (task 1.2) must account for that.
- **Deleting:** removing an author or a parent page leaves the entry, with the link set to null. Permanently deleting an entry or a term removes its rows in `entry_term`. Terms are deleted with their taxonomy.
- **Taxonomies** are rows with a stable `key`, not an enum, because modules add their own. `category` (hierarchical) and `tag` are created by `SeedDefaultTaxonomies`, which runs in `DatabaseSeeder` and never overwrites a renamed one. A term's parent must be in the same taxonomy; the term actions enforce that (task 1.10).
- **Public visibility** (`Entry::published()`): status published and `published_at` in the past. Scheduled entries become published in task 1.3.
- **Indexes:** (type, locale, slug) unique; (type, status, published_at) for listings; every foreign key indexed.
- **Sample content:** `DemoContentSeeder` is for local development only, is not in `DatabaseSeeder`, and refuses to run in production.

## Consequences
- The TypeScript types now include `EntryType`, `EntryStatus` and `Locale` (generated from the enums).
- A custom type registry will change how `type` is cast; the column already accepts any string up to 50 characters. (Done in task 3.2: ADR 0012 replaces the `EntryType` enum with `ContentTypeRegistry`.)
- Revisions, SEO metadata and menus add their own tables later and point at `entries`.
