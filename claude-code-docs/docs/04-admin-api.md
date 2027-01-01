# 04 Admin API and authentication

All admin traffic goes through `/api/admin/v1`, a JSON REST API with one consistent shape, generated TypeScript types and OpenAPI docs.

## Authentication (Sanctum SPA mode)
1. React calls `GET /sanctum/csrf-cookie`, then `POST /admin/login` with email or mobile + password. With 2FA on (and no valid trusted-device cookie) the answer is `{ "two_factor": true }` and nobody is signed in yet; `POST /admin/two-factor-challenge` with `code` (or `recovery_code`) and `trust_device` finishes the sign-in (ADR 0015).
   - A role with `requires_two_factor` blocks every `/api/admin/v1` route except `/me` and `me/two-factor/*` with 403 `two_factor_setup_required` until the user sets 2FA up; the admin then shows only the setup screen.
   - Own language: `PATCH /me` with `{ locale }` (`fa` or `en`), for every signed-in user and their own account only (`UserPolicy::updateOwnLanguage`); answers like `GET /me`. Nothing else of the account can be changed here.
   - Own 2FA settings: `POST me/two-factor` (start: secret and QR code), `POST me/two-factor/confirm` (code: turns it on, returns recovery codes), `POST me/two-factor/recovery-codes`, `DELETE me/two-factor`; all need a password confirmation (423). `DELETE users/{user}/two-factor` turns it off for someone else (`users.update`).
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
| Errors | Always `{ message, code }`, plus `errors: { field: [..] }` for 422. Codes: 400 `invalid_query` (unknown filter, sort or include), 401 `unauthenticated` / `session_expired`, 403 `forbidden` / `privilege_escalation` / `two_factor_setup_required`, 404 `not_found`, 405 `method_not_allowed`, 409 `edit_conflict` (with `current_updated_at`), 419 `csrf_token_mismatch`, 422 `validation_failed`, 423 `password_confirmation_required`, 429 `too_many_requests` (with `Retry-After`), 500 `server_error`. Production errors never include stack traces, SQL, file paths or class names. See ADR 0004 |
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
| `GET /languages` | `content.view` | The site's languages that are on, the main one first (`LanguageData`: `code`, `label`, `rtl`, `main`). Not paginated |
| `GET /content-types` | `content.view` | Every registered content type (`ContentTypeData`, task 3.2, ADR 0012): `name`, `label`, `singular_label`, `built_in`, `prefix`, `hierarchical`, `archive`, `dated`, `excerpt`, `featured_image`, `icon`, `fields` (`name`, `type` text/textarea/number/boolean/select/url/date/media/list/reference, `label`, `required`, `help`, `options`, `min`, `max`, `decimals`; for a list also `fields`, the fields of its rows, and `numbering` `{ group, number }`; for a reference `of`, the list it chooses from; ADR 0022; for a text that may warn, `pattern` and `warning`; for a text whose place is picked on a map, `map` `{ tiles, credit, credit_url, latitude, longitude, fills }`, ADR 0024), `taxonomies` (keys its entries may use), `templates` (`{ value, label }`), `groups` (`{ label, fields }`, names of the fields shown in the middle of the editor; ADR 0023) and `quick_create` (a "New ..." button on the dashboard). Labels are translated. Not paginated |
| `GET /content-types/{type}/fields/{field}/place?latitude=&longitude=&locale=` | `content.create` | What is known about a place picked on the field's map (ADR 0024): `{ values: { <field name>: text } }` for the fields in `map.fills`, in the entry's language. Empty when nothing is known or the map service does not answer; 404 for a field without a map. 30 a minute |
| `GET /reusable-blocks`, `GET /page-templates` | `content.view` | The content library (task 3.3, ADR 0013): `LibraryItemData` (`id`, `name`, `content` blocks, `author`, dates), by name. Not paginated |
| `POST /reusable-blocks`, `POST /page-templates` | `content.create` | `name` (≤100) and `content` (blocks, checked like an entry's; errors keyed `content.2.attrs.url`). A reusable block may not contain a `reusable` block (422 on `content.<n>.type`) |
| `PATCH /reusable-blocks/{id}`, `PATCH /page-templates/{id}` | `content.update_any` | Only the fields sent. Saving a reusable block changes every page that uses it |
| `DELETE /reusable-blocks/{id}`, `DELETE /page-templates/{id}` | `content.update_any` | A reusable block still used by an entry answers 422 on `reusable_block` with the count |
| `GET /entries` | `content.view` | Filters: `type` (any registered type), `locale`, `status`, `author`, `term`, `published_after`, `published_before`, `search` (title, slug, excerpt), `trashed` (`only`, `with`). Sorts: `title`, `published_at`, `created_at`, `updated_at` (default `-updated_at`). Rows have no content blocks. `translation_outdated` is set on a translation that lags behind; `outdated_translations` lists, on a main-language entry, the languages of such translations |
| `GET /entries/{id}` | `content.view` | Full entry; trashed entries too; `content` blocks upgraded to their current versions |
| `POST /entries` | `content.create` | Always a draft by the signed-in user; `type` is a registered type; `fields` holds `featured_image` and the type's own fields (keys it does not declare are dropped; a bad value answers 422 on `fields.<name>`); `template` must be one the type lists, when it lists any; `terms` is a list of term ids from the taxonomies the type uses (422 on `terms` otherwise); `seo` as below; `content` is checked against the block types (errors keyed like `content.2.attrs.url`) |
| `PATCH /entries/{id}` | `content.update` own, or `content.update_any` | Only the fields sent; `updated_at` for 409; type, language and status are not changed here |
| `DELETE /entries/{id}` | `content.delete` own, or `content.delete_any` | Moves to the trash |
| `POST /entries/{id}/restore` | as delete | A published or scheduled entry comes back as a draft when the user may not publish it |
| `POST /entries/{id}/submit` | as update | Draft → pending (for authors who cannot publish) |
| `POST /entries/{id}/publish`, `/schedule`, `/unpublish` | `content.publish`, on own entries or with `content.update_any` | `schedule` takes `published_at` (future, ISO 8601). Publishing or scheduling an entry whose required fields are empty answers 422 on `fields.<name>`; so does saving one that is already published or scheduled |
| `POST /entries/bulk` | `content.view`, then each entry's own permission | `{ action: publish\|unpublish\|submit\|trash\|restore, ids: [≤100] }`; answers `{ data: { succeeded: [ids], failed: [{ id, code, message }] } }` with codes `forbidden`, `not_found`, `invalid_transition`, `incomplete` (required fields empty) |
| `POST /entries/{id}/translations` | `content.view` on the entry and `content.create` | `{ locale }` (ADR 0020): a new draft in that language with a copy of the title, content, fields, terms and template, linked to this entry. 201 with the new entry. 422 on `locale` when the language is off or the entry already exists in it (also in the trash) |
| `GET /entries/{id}/translations` | `content.view` on the entry | `TranslationOverviewData` (ADR 0021): `automatic` (the service is set up), `source_id` (the main-language entry) and `translations`, each with `outdated`, `translated`, `status` (`queued`, `running`, `failed`, `ready` or null) and `error`. The same answer for every entry of the group |
| `POST /entries/{id}/translations/automatic` | `content.view` on the entry, `content.create`, and the right to update each existing translation | `{ locales: ["en", "ar"] }`: queues the translation from the main language, making missing drafts first. 202 with the overview. 422 when the service is not set up, or when the user has an autosaved copy of a published translation. A published translation is never changed: the text becomes the user's autosaved copy (`ready`). 30 a minute |
| `POST /entries/{id}/translations/current` | Right to update the entry | Says that this translation matches the main language as it is now. Answers the overview |
| `GET /entries/{id}/autosave` | as update | The signed-in user's autosaved copy (`EntryAutosaveData`) or `null` |
| `PUT /entries/{id}/autosave` | as update | The editor's autosave, every 30 s; same body as `PATCH` (with `updated_at` for 409). Drafts and pending entries are saved directly; published and scheduled entries go to the user's own copy (`entry_autosaves`), never live. Answers `{ data: { target: entry|copy, saved_at, entry } }` |
| `DELETE /entries/{id}/autosave` | as update | Discards the user's copy (204) |
| `GET /entries/{id}/revisions` | as update | The entry's saved versions, newest first (`RevisionData`: id, title, author, created_at). At most `walnut.content.revisions_keep` (20) |
| `GET /entries/{id}/revisions/{revision}` | as update | One revision with everything it holds (`RevisionDetailData`: title, slug, excerpt, blocks at their current versions, fields, template, the terms that still exist, SEO fields). A revision of another entry is a 404 |
| `POST /entries/{id}/revisions/{revision}/restore` | as update | Puts the revision's title, excerpt, blocks, fields, template, terms and SEO fields back, as an ordinary save (`updated_at` for 409; blocks and the HTML permission are checked again; a trashed entry is a 422). The slug, parent, status and dates are not restored. Answers the saved entry. Logged in the activity log as `revision_restored` |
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

`EntryData` has `locale` and `translations` (`id`, `locale`, `title`, `status`, `trashed` of the same entry in other languages). A term's create and update also take `translations: [{ locale, name, slug?, description? }]` for the additional languages: only the languages sent change, and an empty name removes that translation. `TermData` returns them (ADR 0020).

Entries take the same `seo` plus `og_image_id` (a media id for the sharing image) on create, update and autosave (task 1.16), and `EntryData` and `EntryAutosaveData` return it as `SeoMetaData`. An autosaved copy keeps its own `seo` until the copy is saved. The SEO title is the whole `<title>`; without one the page prints `Title | Site name`.

`GET /blocks` (`content.view`) lists the registered block types (core and enabled modules) with their version, fields, allowed children (`allowed`, `except`, `max`) and allowed containers (`parents`) and the permission needed to add or change one (`permission`), for the editor (ADR 0007). Adding or changing an HTML block needs `content.html`; without it the save answers 422 on `content.<n>.type` and the attempt is logged.

Every entry in a response has `abilities` (`update`, `publish`, `delete`) for the signed-in user, so the admin shows only actions that will work. Default roles: Admin holds every `content.*` permission; Editor holds all of them except `content.html` (raw HTML blocks), so both manage taxonomies and terms (`content.terms`); Author holds `content.view`, `content.create`, `content.update` and `content.delete` (own entries only, no publishing). State refusals answer 422 `invalid_transition` (docs/03 entry life cycle).

## Media
The media library (ADR 0008). Every upload, whether one request or chunked, goes through the same checks (docs/07): safe name, extension on the allow-list, content type detected by `finfo` matching it, images re-encoded and at most 40 megapixels. A refused file answers 422 on `file` (chunked start: `name`).

| Endpoint | Permission | Notes |
| --- | --- | --- |
| `GET /media` | `media.view` | Filters: `search` (name, original name, alt, caption), `folder` (an id or `root`), `kind` (`image`, `video`, `audio`, `document`), `uploaded_by`, `month` (a Jalali month, `1405-09`, in Tehran time). Sorts: `created_at`, `name`, `size` (default `-created_at`). Items are `MediaData` |
| `GET /media/summary` | `media.view` | `MediaSummaryData`: `files` and `bytes` (count and storage used), `max_upload_bytes` and `extensions` (the allowed types), for the library header and drop zone |
| `GET /media/{id}` | `media.view` | `MediaData`: `url`, and `thumb_url`, `medium_url`, `large_url` (WebP) once the queued conversions exist, else null |
| `POST /media` | `media.upload` | Multipart `file`, `folder_id?`, `alt?`, `caption?`. For files up to the host's single-request limit; larger files use the chunked endpoints. 201 |
| `PATCH /media/{id}` | `media.update` (own) or `media.update_any` | `name`, `alt`, `caption`, `folder_id`; only the fields sent change |
| `DELETE /media/{id}` | `media.delete` (own) or `media.delete_any` | Deletes the file and its conversions. 204 |
| `POST /media/uploads` | `media.upload` | `{ name, size, folder_id? }` starts a chunked upload; the name is checked now. Answers `MediaUploadData` with `id` and `chunk_size`. At most 5 open uploads per user. 201 |
| `POST /media/uploads/{id}/chunks` | `media.upload`, own upload | Multipart `index` (from 0) and `chunk`: exactly `chunk_size` bytes except the last, in order. A chunk already stored is acknowledged again; a gap answers 422 on `index` |
| `POST /media/uploads/{id}/complete` | `media.upload`, own upload | `{ alt?, caption? }`. Every byte must have arrived; the file then goes through the upload checks. 201 with `MediaData`; a refused file deletes the upload |
| `DELETE /media/uploads/{id}` | `media.upload`, own upload | Cancels and deletes the parts. 204. Unfinished uploads are deleted after 24 hours anyway |
| `GET /media/folders` | `media.view` | Every folder (`MediaFolderData` with `parent_id` and `media_count`); the admin builds the tree |
| `POST /media/folders` | `media.folders` | `{ name, parent_id? }`. 201 |
| `PATCH /media/folders/{id}` | `media.folders` | Rename or move; moving into itself or a subfolder answers 422 on `parent_id` |
| `DELETE /media/folders/{id}` | `media.folders` | Its files and subfolders move up to its parent. 204 |

Every file has `abilities` (`update`, `delete`) for the signed-in user. Default roles: Admin and Editor hold every `media.*` permission; Author holds `media.view`, `media.upload`, `media.update` and `media.delete` (own files only).

## Settings

Groups come from the settings registry; a group is listed only when the user may view it.

| Endpoint | Permission | Notes |
| --- | --- | --- |
| `GET /settings` | `settings.view` (per group) | Every visible group as `SettingsGroupData`: `name`, `fields` (`key`, `type`, `widget`, `secret`, `nullable` (whether it may be left empty), and `options` — `{ value, label }` choices — for a `select` widget) and `values`. Secret values are masked, never returned |
| `PATCH /settings/{group}` | `settings.update` | `{ values: { key: value } }`: only the keys sent change; keys outside the group answer 422 on `values`. Values follow each definition's rules. Answers the group |
| `PATCH /settings/scripts` | `settings.scripts`, password confirmation | The header and footer script group. Same body. Each changed key is logged with before and after values (log name `settings`) |
| `POST /settings/translation/test` | `settings.update` | Translates one sentence with the saved translation settings: `{ ok, message }`. 10 a minute |

Groups: `general` (site name, tagline, logo and favicon as media ids, contact details, social links), `reading` (`front_page_id`: an untrashed page or null for the latest posts, offered as a select of pages; `posts_per_page`: 1 to 50, default 10), `seo` (task 1.16: `home_description`, `default_og_image_id` as a media id, `entity_type`: `organization` or `person`, for the home page's structured data; task 1.18: `robots_txt`, up to 5,000 characters, empty for the defaults), `languages` (ADR 0020; for each additional language, with its code as prefix: `ar_enabled`, `ar_site_name`, `ar_tagline`, `ar_contact_address`, `ar_home_description`), `translation` (ADR 0021: `enabled`, `base_url`, `api_key` (secret), `model`, `instructions`, and a word list per additional language such as `glossary_ar`; a new `base_url` without a new key clears the key), `login` (task 4.7, the look of the sign-in pages: `logo_media_id`, `background_media_id`, `title`, `text`, `accent_color` as `#rrggbb`, `corners`: `rounded` or `sharp`, `always_dark`; public, printed in the admin shell), `maintenance` (`mode`, `message`), `scripts` (`header_script`, `footer_script`). `settings.view` and `settings.update` cover all but `scripts`. Admin holds all three by default; Editor holds none.

## Appearance

The theme and its settings (task 3.8, ADR 0016). All need `themes.manage`.

| Endpoint | Notes |
| --- | --- |
| `GET /appearance` | `AppearanceData`: the theme folders (`ThemeData`, broken ones with `problems`), `active`, the active theme's `settings` with values, and why a chosen theme is not in use |
| `PUT /appearance/theme` | `{ theme }`: publishes its assets and switches; 422 when it cannot be used |
| `PATCH /appearance/settings` | `{ theme, values: { key: value or null } }` for the active theme; 422 per `values.<key>`, or on `theme` when another theme became active |

## System tools

Task 3.10, ADR 0017.

| Endpoint | Permission | Notes |
| --- | --- | --- |
| `GET /system` | `system.view` (Admin) | `SystemOverviewData`: `server` checks (`php`, `extensions`, `disk`, `writable`), `site` checks (as on the dashboard's health card) and `cms_version` |
| `POST /system/cache` | `system.cache` (Admin) | Clears the guest page cache, rendered entry content and compiled views, not the rest of the application cache. Logged. 204 |
| `GET /system/logs` | `system.logs` (Super Admin), password confirmation | `file?` is a name from `files`; without it the newest. `LogData`: `file`, `files`, `lines` (at most 500, redacted), `truncated`. An unknown name is a 404 |

## Redirects

Every route needs `redirects.manage` (Admin and Editor by default; task 1.17).

| Endpoint | Notes |
| --- | --- |
| `GET /redirects` | `RedirectData` (`from_path`, `to_path`, `status_code`, `hits`, `last_hit_at`, `created_at`). Filters: `search` (from or to), `status_code`. Sorts: `from_path`, `hits`, `last_hit_at`, `created_at` (default `-created_at`) |
| `POST /redirects` | `{ from_path, to_path, status_code? }` (301 default, or 302). `from_path` is a path of this site (or an address of this site, reduced to its path), never `/`; `to_path` a path of this site or an http(s) address (docs/07). A duplicate `from_path`, a loop or a chain longer than one hop is 422 on the field. Removes the path from the 404 log. 201 |
| `PATCH /redirects/{id}` | The same fields; only those sent change |
| `DELETE /redirects/{id}` | 204 |
| `POST /redirects/bulk` | `{ action: "delete", ids }` (at most 100). Answers `{ data: { deleted } }` |
| `POST /redirects/import` | Multipart `file`: CSV (UTF-8, at most 1 MB and 5,000 rows; commas or semicolons) with `from`, `to` and optional `status`; a header row is optional. A row whose `from` already has a redirect overwrites it. Rows failing the checks above are skipped. Answers `RedirectImportResultData`: `created`, `updated`, `skipped`, `problems` (`line`, `message`; the first 100) |
| `GET /not-found-log` | `NotFoundLogData` (`path`, `hits`, `last_seen_at`). Filter: `search`. Sorts: `path`, `hits`, `last_seen_at` (default `-hits`) |
| `DELETE /not-found-log/{id}` | Removes one path. 204 |
| `DELETE /not-found-log` | Clears the log. 204 |

## Forms

Task 3.4, ADR 0019. `forms.view` is held by Admin and Editor, `forms.manage` by Admin.

| Endpoint | Permission | Notes |
| --- | --- | --- |
| `GET /forms` | `forms.view` | Every form as `FormData`, with `submissions_count` and `unread_count`. Forms declared by modules are included |
| `GET /form-options` | `forms.view` or `content.view` | `{ id, name }` of the forms in use, for the block picker |
| `POST /forms` | `forms.manage` | `{ name, fields, settings? }`. `fields` (1 to 50): `name` (`a-z`, digits, `_`; unique), `type` (`text`, `textarea`, `email`, `tel`, `number`, `select`, `radio`, `checkbox`, `file`), `label`, `required`, `placeholder`, `help`, `width` (`full`, `half`, `third`), `options` (needed for `select` and `radio`), `max_length`, `extensions`, `max_size_mb` (1 to 20). `settings`: `submit_label`, `success_message`, `notify` (at most 5 addresses). 201 |
| `GET /forms/{id}` | `forms.view` | |
| `PATCH /forms/{id}` | `forms.manage` | Only what is sent changes. A module's form ignores `fields` |
| `DELETE /forms/{id}` | `forms.manage` | With its messages and files. 422 for a module's form while the module is on. 204 |
| `GET /forms/{id}/submissions` | `forms.view` | `FormSubmissionData`. Filter: `search`. Sort: `created_at` (default `-created_at`) |
| `GET /forms/{id}/submissions/{sid}` | `forms.view` | Marks it read |
| `GET /forms/{id}/submissions/{sid}/files/{index}` | `forms.view` | The attachment, as a download |
| `GET /forms/{id}/submissions/export` | `forms.view` | CSV (UTF-8 with BOM, oldest first, Jalali dates, formula cells escaped). Logged |
| `POST /forms/{id}/submissions/bulk` | `forms.view`; `delete` also `forms.manage` | `{ action: "delete" or "mark_read", ids }` (at most 100). Answers `{ data: { affected } }` |

### The public endpoint

Not part of the admin API: no session and no CSRF token (ADR 0019).

| Endpoint | Notes |
| --- | --- |
| `POST /forms/{id}` | The form's fields (multipart when it has a file), `_stamp` and an empty `_website`. With `Accept: application/json`: 200 `{ message }`, or 422 `{ message, errors }` keyed by field name (`form` for the whole). Otherwise 303 to `/forms/{id}/sent`, or the themed form with errors (422). 403 from another site's `Origin`, 404 for an unknown or switched-off form, 413 when too large, 429 over the limit |

## Menus

Every route needs `menus.manage` (Admin and Editor by default).

| Endpoint | Notes |
| --- | --- |
| `GET /menus` | Every menu (`MenuSummaryData`: `name`, `locale`, `location`, `items_count`) |
| `GET /menus/locations` | The active theme's `menu_locations` (`MenuLocationData`: `key`, `label`, `menu_id` of the main language's menu that fills it or null) |
| `POST /menus` | `{ name, locale?, location? }`; the main language without a `locale`. 201 with `MenuData` |
| `GET /menus/{id}` | `MenuData`: `items` flat, siblings in order (`MenuItemData`: `parent_id`, `position`, `label`, `type` `entry` or `url`, `entry` with `title`, `type`, `status`, `published`, `trashed`, `path`, or `url`, `new_tab`) |
| `PATCH /menus/{id}` | `name`, `locale`, `location`; only the fields sent change. A location must be one the theme declares; taking a location another menu of the same language fills moves it to this menu |
| `PUT /menus/{id}/items` | `{ items: [{ key, parent_key, label, type, entry_id?, url?, new_tab }] }`, every item in tree order (a parent before its children), replacing the saved list. At most 300 items and three levels; URLs pass the scheme allow-list (docs/07); entries must exist, and linking one the menu does not link yet needs `content.view`. Errors are 422 on `items.{index}.{field}`. Answers `MenuData` |
| `DELETE /menus/{id}` | Deletes the menu and its items. 204 |

### Dashboard
| Endpoint | Permission | Notes |
|---|---|---|
| `GET /dashboard` | any signed-in user | `{ data: { waiting, widgets: [{ key, column, data }] } }`. Only the cards the user may see are sent: each widget checks its own permission (drafts and scheduled need `content.view`, items that need the user check `content.publish` and `redirects.manage` per item, site health needs `settings.view`, quick draft needs `content.create`). `waiting` is the number of things waiting for the user. The site health card reads a scheduler heartbeat written every minute by the scheduler |

## Tests required for every endpoint
Happy path, validation errors, unauthenticated (401), permission denied (403), not found, and conflict (409) where it applies. Object-level checks get their own test (for example, an Author cannot update another author's entry). A route-walking permission-matrix test fails if any `/api/admin/v1` route has no permission-denied test.
