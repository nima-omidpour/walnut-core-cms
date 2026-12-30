# 03 Data model

One `entries` table holds pages, posts and custom types, so revisions, SEO, slugs and search work the same for every content type.

| Table | Key columns | Notes |
| --- | --- | --- |
| `entries` | id, type (a content type name from the registry: `page`, `post` or a module's own, ADR 0012), title, slug (190), status (draft/pending/scheduled/published), content (JSON list of blocks `{ id, type, v, attrs, children? }`, ADR 0007), fields (JSON; `featured_image` holds a media id; the other keys are the fields the content type declares, such as `{ "client": "…", "completed_on": "2026-05-01", "logo": 12 }`; a list field holds rows `[{ "id": "…", … }]`, ADR 0022), excerpt, author_id, parent_id, template, published_at, locale, search_text (normalised text for the site search, FULLTEXT on MySQL, task 3.5), timestamps, soft deletes | Unique (type, locale, slug); indexes (type, status, locale, deleted_at, published_at) for public lists, (status, published_at) for the scheduler and (type, deleted_at, updated_at) for the admin list (task 2.4); author and parent set to null when deleted. Trash is the soft delete, not a status `locale` is the entry's language; `translation_key` (ULID, null without translations) is shared by the entries that translate each other, unique with `locale` (ADR 0020) |
| `entry_fields` (v1: the JSON `fields` column on entries) | entry_id, key, value (JSON) | Custom-type fields |
| `reusable_blocks`, `page_templates` | id, name (100), content (JSON list of blocks), created_by (set to null when the user is deleted), timestamps | The content library (task 3.3, ADR 0013). Entries point to a reusable block with a `reusable` block (`attrs.ref` = id); a page template is copied into a new entry and not linked. Index on name |
| `revisions` | id, entry_id, user_id (null when the user is deleted), snapshot (JSON), created_at | A snapshot of the entry right after every save (`RecordRevision`, task 3.1); the newest N per entry are kept (`walnut.content.revisions_keep`, env `WALNUT_REVISIONS_KEEP`, default 20). The snapshot holds title, slug, excerpt, blocks, fields, template, term ids and the SEO fields, never status, dates, author or parent. A save that leaves the entry equal to its newest revision adds none. Autosaves (30 s) add none: they are not a save the editor chose. Deleted with the entry |
| `entry_autosaves` | id, entry_id, user_id, title, slug, excerpt, content (JSON), fields (JSON), terms (JSON term ids), seo (JSON, task 1.16), timestamps | The editor's autosave of a published or scheduled entry (`AutosaveEntry`), one per entry and user (unique); the live entry stays as it is until the user saves, and that save deletes the saver's copy. Drafts and pending entries autosave into the entry itself. Deleted with the entry or the user |
| `taxonomies` | id, key (category/tag/custom, unique), name, hierarchical | Built-in category and tag are seeded; they can be renamed but not deleted. Custom taxonomies can be created and deleted |
| `terms` | id, taxonomy_id, parent_id, name, slug, description, position | Unique (taxonomy_id, slug); nested categories via parent_id (only in hierarchical taxonomies; never under itself or its own descendant); `position` orders siblings from 0. Deleting a term moves its children up to its parent; deleted with their taxonomy |
| `term_translations` | id, term_id, taxonomy_id, locale, name, slug (190), description, timestamps | A term's texts in an additional language (ADR 0020). Unique (term_id, locale) and (taxonomy_id, locale, slug); deleted with the term. Without a row the term shows its main-language texts |
| `translation_states` | id, entry_id (unique), snapshot (JSON), outdated, translated_at, status (queued/running/failed/ready), error, status_at, run, requested_by, pending (JSON), timestamps | One row per translated entry (ADR 0021): the main-language texts it was last matched with, whether they changed since, and its automatic translation. Deleted with the entry |
| `entry_term` | entry_id, term_id | Pivot; primary key (entry_id, term_id), index term_id; rows go with either side |
| `media` | spatie/medialibrary schema + folder_id, original_name, alt, caption, width, height, uploaded_by | Every row belongs to the `default` row of `media_libraries` (ADR 0008). Files on the `media` disk (`public/media/<id>/<ULID>.<ext>`). Conversions thumb (400), md (960), lg (1920), WebP, queued. Folder and uploader set to null when deleted |
| `media_folders` | id, name, parent_id | Nested; deleting one moves its files and subfolders up to its parent |
| `media_libraries` | id, key (unique) | The owner model the package needs; one row, `default` |
| `media_uploads` | id (ULID), user_id, original_name, size, received, chunk_size, folder_id, timestamps | Chunked uploads in progress; parts in `storage/app/private/media-chunks`. Deleted with their user, and after 24 hours by `PruneMediaUploads` |
| `menus` / `menu_items` | menu: id, name, locale, location (nullable); item: id, menu_id, parent_id, position, label, linkable (morph) or url, new_tab | Links to entries keep working when slugs change. One menu per theme location; items nest at most three levels. Entry links to unpublished or trashed entries are left out on the site `locale` is the language of the pages that show the menu: a location holds one menu per language, unique (location, locale) (ADR 0020). |
| `seo_meta` | morph (seoable), title, description, canonical, robots, og_image_id, schema (JSON) | One row per entry or term (unique on the morph). Terms use it since task 1.10 and entries since task 1.16 (`SaveSeoMeta`); a row with every field empty is deleted, and it is removed with its owner (an entry's when it is deleted for good) |
| `redirects` | id, from_path, to_path, status_code, hits, last_hit_at, timestamps | Unique from_path; checked before 404 (task 1.17). Paths are stored decoded (`/blog/نوشته`) with a leading slash and no query or trailing slash; on MySQL/MariaDB they compare byte for byte (`utf8mb4_bin`). `to_path` is a path of this site (may keep a query) or an http(s) address |
| `not_found_log` | id, path, hits, last_seen_at | One row per public path that answered 404 (GET/HEAD, without the query), counted with one upsert. Feeds "create redirect"; a redirect for the path removes its row. A daily job keeps the 5,000 seen most recently, none older than 90 days |
| `forms` / `form_submissions` | form: id, key, name, fields (JSON), settings (JSON); submission: form_id, data (JSON), files (JSON), source, ip, user_agent, read_at | `key` is set for a form a module declares (unique). `data` keeps each answer with its label. Attachments are on the private disk (`storage/app/private/form-attachments`). Submissions are pruned after `forms.retention_days` (180) with their files (task 3.4, ADR 0019) |
| `users` + spatie permission tables | users: name, email, mobile, password, two_factor_secret, two_factor_recovery_codes, two_factor_confirmed_at, two_factor_last_used_step, locale, password_changed_at, last_login_at, last_login_ip. roles: level, is_system, requires_two_factor | Mobile for SMS login later. 2FA secret and recovery codes use the `encrypted` cast; `two_factor_last_used_step` blocks code replay; `requires_two_factor` is on for Super Admin and Admin by default (task 3.6, ADR 0015) |
| `settings` | group, key, value (JSON), is_secret | Cached; typed via settings classes; secret values use the `encrypted` cast and are never returned by the API. The internal `appearance` group holds the chosen theme and each theme's setting values (ADR 0016) |
| `activity_log` | spatie/activitylog schema | |
| `modules` | name, version, enabled, installed_at | Module registry |
| `jobs`, `failed_jobs`, `cache`, `sessions` | Laravel defaults | Database drivers on shared hosting |

## Rules
- All timestamps stored in UTC, shown in Jalali/Tehran time in the UI.
- Slugs are normalised (`SlugNormalizer`): Arabic letter forms to Persian (ي ى → ی, ك → ک, ة ۀ → ه, أ إ → ا, ؤ → و), Persian and Arabic digits to Latin digits, diacritics and the tatweel removed, ZWNJ treated as a word break (`کتاب‌ها` → `کتاب-ها`), Latin letters lower-cased, everything that is not a letter or digit (spaces, punctuation, emoji) collapsed to one dash, at most 190 characters cut at a dash. Persian letters stay as they are in the URL. In Arabic content the letters stay Arabic instead (ة, أ, ؤ are kept; ی → ي, ک → ك) (ADR 0020). Unique per type and locale (`GenerateEntrySlug`): a taken slug gets `-2`, `-3`, ...; trashed entries still hold their slug; a title with nothing usable falls back to the type name. Pages live at `/{slug}`, so a page never gets a word the site's own routes use (`EntryUrl::RESERVED_PAGE_SLUGS`) or a custom content type's URL prefix (`EntryUrl::takenPageSlugs()`): `blog` becomes `blog-2`. Entries of a custom type live at `/{prefix}/{slug}` (task 3.2).
- Terms an entry may use depend on its content type (task 3.2, ADR 0012): a custom type uses the taxonomies it lists; pages and posts use every taxonomy no custom type lists.
- Every foreign key is indexed. Soft deletes on entries.
- Enums (type, status, locale) are PHP backed enums.
- Use `Model::preventLazyLoading()` outside production; eager load in queries.
- Do not add money or commerce columns in v1.

## Entry life cycle
Status changes only through the actions in `app/Core/Content/Actions`; each runs in a transaction on a row-locked copy and fires its event after the commit (`EntryCreated`, `EntryUpdated` with the changed attribute names and the old slug, `EntryPublished`, `EntryScheduled`, `EntryUnpublished`, `EntryTrashed`, `EntryRestored`). Slow listeners (cache, sitemaps, search) are queued.

| Action | From | To | Notes |
| --- | --- | --- | --- |
| CreateEntry | (new) | draft | Slug from the typed slug or the title; retried if a concurrent save took it |
| UpdateEntry | any but trashed | same | Only given fields; type, language and status never change here; a new title keeps the slug; 409 on a stale `updated_at` |
| PublishEntry | draft, pending, scheduled | published | `published_at` becomes now, unless it already holds a past date (republishing keeps the original date) |
| SubmitEntryForReview | draft | pending | An author who may not publish hands the entry to the editors (`EntrySubmittedForReview`) |
| ScheduleEntry | draft, pending, scheduled | scheduled | Time must be in the future; a published entry must be unpublished first |
| UnpublishEntry | published, scheduled, pending | draft | A published entry keeps its date; a cancelled schedule forgets it; a pending entry goes back to its author |
| TrashEntry | any but trashed | (trashed) | Soft delete; keeps status, slug and terms |
| RestoreEntry | trashed | previous status | A scheduled entry whose time passed in the trash comes back as a draft |

Anything else is refused with 422 `invalid_transition`; an invalid parent is a 422 on `parent_id`. `PublishScheduledEntries` runs every minute from the scheduler (`schedule:run` cron) without the queue, and publishes scheduled entries whose time has come (re-checked under a row lock, so running twice is safe; trashed entries are skipped).

## Security and privacy rules
- Every model declares `$fillable` (never `$guarded = []`); `password`, `remember_token` and 2FA columns are in `$hidden`.
- Secrets at rest (2FA secrets, recovery codes, secret settings) use Laravel's `encrypted` cast, which depends on `APP_KEY`. Losing `APP_KEY` makes them unrecoverable, so the backup guide covers it.
- Personal data has a retention period enforced with `Prunable` models and the scheduler: `form_submissions` (default 180 days), `not_found_log` (90 days, row cap), login entries in `activity_log` (1 year). All are configurable.
- Original upload filenames are stored as data only; files on disk use random names.
- `revisions` snapshots must not copy secret or hidden fields: they are built from a fixed list of editable fields, never from the whole row.
