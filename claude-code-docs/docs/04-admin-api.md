# 04 Admin API and authentication

All admin traffic goes through `/api/admin/v1`, a JSON REST API with one consistent shape, generated TypeScript types and OpenAPI docs.

## Authentication (Sanctum SPA mode)
1. React calls `GET /sanctum/csrf-cookie`, then `POST /admin/login` with email or mobile + password (+ 2FA code if enabled).
2. The session cookie (HttpOnly, Secure on HTTPS, SameSite=Lax) authenticates later calls; Axios sends `X-XSRF-TOKEN` automatically. The session ID is regenerated on login; logout invalidates the session.
3. Admin and API share one domain, so no CORS setup is needed in the default install. `SANCTUM_STATEFUL_DOMAINS` lists only the site's own host; never use wildcards or `supports_credentials` with a broad origin list.
4. Rate limit login (5 per minute per IP and per account); after 10 failures in 15 minutes apply a 15-minute cooldown and email the owner (never a permanent lock). Failed and successful logins go to the activity log. Error messages never reveal whether an account exists.
5. Sensitive actions require a recent password confirmation (see `07-seo-performance-security.md`); the API answers 423 and the admin shows a confirm-password dialog, then retries.
6. API tokens (Sanctum personal access tokens) are only for future external clients, never for the admin. When added they must be stored hashed, scoped by ability, and have an expiry.

Full security acceptance criteria (sessions, password policy, 2FA, uploads, headers): `07-seo-performance-security.md`.

## Authorisation
Every controller action calls a Policy. Permissions are named `module.action` (`content.publish`, `media.delete`, `settings.update`). `/me` returns the current user's permissions so React hides what the user cannot do; the server still enforces everything.

## Conventions
| Topic | Convention |
| --- | --- |
| URLs | Plural nouns: `/entries`, `/entries/{id}`, `/entries/{id}/publish`, `/media`, `/menus/{id}/items` |
| Methods | GET read, POST create or action, PATCH partial update, DELETE (soft) delete |
| Filtering, sorting, includes | `?filter[status]=draft&filter[type]=post&sort=-published_at&include=author,terms` |
| Pagination | `?page[number]=2&page[size]=25` (default 25, max 100); response `meta` `{ current_page, per_page, total, last_page }` and `links` `{ prev, next }` that keep the filters and sort |
| Response body | `{ "data": ..., "meta": ... }`; resources typed by laravel-data |
| Errors | Always `{ message, code }`, plus `errors: { field: [..] }` for 422. Codes: 400 `invalid_query` (unknown filter, sort or include), 401 `unauthenticated` / `session_expired`, 403 `forbidden` / `privilege_escalation`, 404 `not_found`, 405 `method_not_allowed`, 409 `edit_conflict` (with `current_updated_at`), 419 `csrf_token_mismatch`, 422 `validation_failed`, 423 `password_confirmation_required`, 429 `too_many_requests` (with `Retry-After`), 500 `server_error`. Production errors never include stack traces, SQL, file paths or class names. See ADR 0004 |
| Input | Validated through Form Requests / laravel-data only; unknown fields are ignored, never mass-assigned; sort, filter and include names are allow-listed per endpoint |
| Secrets | Secret fields (SMTP password, API keys) are write-only: responses return `has_value: true`, never the value |
| Concurrency | Client sends back `updated_at` on save; 409 if someone else saved in between |
| Bulk actions | `POST /entries/bulk` with `{ action, ids }` |
| Uploads | Multipart to `/media`, chunked for files over the host's upload limit |
| Versioning | Breaking changes only in `/v2`; additive changes allowed in `v1` |
| Docs | Scramble serves OpenAPI at `/docs/api` (admin-only in production) |
| Types | `php artisan typescript:transform` generates `resources/admin/src/types/generated.ts` from every `#[TypeScript]` laravel-data class and enum under `app/`; a Pest test and a CI step fail if it is out of date. Resources wrap a Data class (`UserResource` returns `UserData::fromModel()`). Envelope and error types (`ApiItem<T>`, `ApiPage<T>`, `ApiError`) are hand-written in `resources/admin/src/types/api.ts` |

## Entries
| Endpoint | Permission (EntryPolicy) | Notes |
| --- | --- | --- |
| `GET /entries` | `content.view` | Filters: `type`, `status`, `author`, `term`, `published_after`, `published_before`, `search` (title, slug, excerpt), `trashed` (`only`, `with`). Sorts: `title`, `published_at`, `created_at`, `updated_at` (default `-updated_at`). Rows have no content blocks |
| `GET /entries/{id}` | `content.view` | Full entry; trashed entries too; `content` blocks upgraded to their current versions |
| `POST /entries` | `content.create` | Always a draft by the signed-in user; `terms` is a list of term ids; `content` is checked against the block types (errors keyed like `content.2.attrs.url`) |
| `PATCH /entries/{id}` | `content.update` own, or `content.update_any` | Only the fields sent; `updated_at` for 409; type, language and status are not changed here |
| `DELETE /entries/{id}` | `content.delete` own, or `content.delete_any` | Moves to the trash |
| `POST /entries/{id}/restore` | as delete | |
| `POST /entries/{id}/submit` | as update | Draft → pending (for authors who cannot publish) |
| `POST /entries/{id}/publish`, `/schedule`, `/unpublish` | `content.publish`, on own entries or with `content.update_any` | `schedule` takes `published_at` (future, ISO 8601) |
| `POST /entries/bulk` | `content.view`, then each entry's own permission | `{ action: publish\|unpublish\|submit\|trash\|restore, ids: [≤100] }`; answers `{ data: { succeeded: [ids], failed: [{ id, code, message }] } }` with codes `forbidden`, `not_found`, `invalid_transition` |
| `GET /entries/{id}/autosave` | as update | The signed-in user's autosaved copy (`EntryAutosaveData`) or `null` |
| `PUT /entries/{id}/autosave` | as update | The editor's autosave, every 30 s; same body as `PATCH` (with `updated_at` for 409). Drafts and pending entries are saved directly; published and scheduled entries go to the user's own copy (`entry_autosaves`), never live. Answers `{ data: { target: entry|copy, saved_at, entry } }` |
| `DELETE /entries/{id}/autosave` | as update | Discards the user's copy (204) |
| `POST /entries/{id}/preview` | `content.view` | `{ data: { url, expires_at } }`: a relative signed link to `GET /preview/entries/{id}`, valid 30 minutes and tied to the user. The page needs that user's session and permission to view the entry, shows their autosaved copy if there is one, is rendered fresh (never from the render cache) and sends `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store, private` and `Referrer-Policy: no-referrer`. An expired or altered link, or someone else's, answers 403 |
| `GET /taxonomies` | `content.view` | Every taxonomy with all its terms (`TaxonomyData`, with `built_in`; terms with `parent_id` and `position`, ordered by position) |
| `POST /taxonomies` | `content.terms` | `{ key, name, hierarchical }`; `key` is unique, `^[a-z][a-z0-9_-]*$`, at most 50 characters. 201 |
| `PATCH /taxonomies/{id}` | `content.terms` | `{ name }`: rename only (the key and nesting never change) |
| `DELETE /taxonomies/{id}` | `content.terms` | Custom taxonomies only (built-in category and tag answer 422); deletes its terms, their entry links and SEO rows. 204 |
| `POST /taxonomies/{id}/terms` | `content.terms` | `{ name, slug?, description?, parent_id?, seo? }`; an empty slug is made from the name (Persian kept), unique per taxonomy. The term goes last among its siblings. 201 with `TermData` |
| `PUT /taxonomies/{id}/terms/order` | `content.terms` | `{ terms: [{ id, parent_id, position }] }` listing every term of the taxonomy exactly once. 422 on `terms` for a missing or foreign term, a parent outside the list, nesting in a flat taxonomy, or a loop. Siblings are renumbered from 0 in the given order. 204 |
| `GET /terms/{id}` | `content.view` | `TermData` with `description` and `seo` |
| `PATCH /terms/{id}` | `content.terms` | Same fields as create, all optional. Renaming keeps the slug; an empty slug makes a new one. Moving under itself or its own descendant answers 422 on `parent_id`; a moved term goes last among its new siblings |
| `DELETE /terms/{id}` | `content.terms` | Its children move up to its parent (after its siblings); its entry links and SEO row are removed. 204 |

Term `seo` is `{ title (≤190), description (≤500), canonical (http/https URL, ≤2048), robots (noindex,follow \| index,nofollow \| noindex,nofollow) }`, stored in `seo_meta`. Only the fields sent change; empty values clear them.

`GET /blocks` (`content.view`) lists the registered block types (core and enabled modules) with their version, fields, allowed children (`allowed`, `except`, `max`) and allowed containers (`parents`) and the permission needed to add or change one (`permission`), for the editor (ADR 0007). Adding or changing an HTML block needs `content.html`; without it the save answers 422 on `content.<n>.type` and the attempt is logged.

Every entry in a response has `abilities` (`update`, `publish`, `delete`) for the signed-in user, so the admin shows only actions that will work. Default roles: Admin holds every `content.*` permission; Editor holds all of them except `content.html` (raw HTML blocks), so both manage taxonomies and terms (`content.terms`); Author holds `content.view`, `content.create`, `content.update` and `content.delete` (own entries only, no publishing). State refusals answer 422 `invalid_transition` (docs/03 entry life cycle).

## Tests required for every endpoint
Happy path, validation errors, unauthenticated (401), permission denied (403), not found, and conflict (409) where it applies. Object-level checks get their own test (for example, an Author cannot update another author's entry). A route-walking permission-matrix test fails if any `/api/admin/v1` route has no permission-denied test.
