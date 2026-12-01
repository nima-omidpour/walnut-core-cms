# 0004 Admin API foundation

## Context
Every admin screen talks to `/api/admin/v1` (docs/04). Task 0.9 makes all endpoints look and fail the same way before many more are added: one route group, one response envelope, one error format with machine codes, allow-listed querying, conflict detection and OpenAPI docs.

## Decision
- **Route group:** `AdminApi::routes(fn () => ...)` adds the `api/admin/v1` prefix, the `admin.api.` route-name prefix, `auth:sanctum` and the `admin-api` rate limit (120 requests per minute per user). Every route still needs a `can:` middleware and a row in the permission matrix (ADR 0003).
- **Envelope:** one item is `{ "data": {...} }`. A page is `{ "data": [...], "meta": { "current_page", "per_page", "total", "last_page" }, "links": { "prev", "next" } }`. The links keep the request's filters, sort and page size. Resources extend `ApiResource`, which produces this shape for collections.
- **Paging:** `page[number]` and `page[size]` (default 25, max 100), through `Pagination::paginate()` and the `ListRequest` base request.
- **Querying:** spatie/laravel-query-builder 7.x (the latest 7.3.9 needs PHP 8.4). Each list endpoint allow-lists its filters, sorts and includes; anything else answers **400 `invalid_query`** with a message naming the allowed values. Search filters re-join comma-separated values, because the package splits filter values on commas.
- **Errors:** `ApiExceptionRenderer` renders every exception for `api/*`, `admin/*` and JSON requests as `{ message, code }`, plus `errors` for validation. Codes: `invalid_query` 400, `unauthenticated` 401, `forbidden` 403, `not_found` 404, `method_not_allowed` 405, `conflict` 409 (generic), `csrf_token_mismatch` 419, `validation_failed` 422, `locked` 423 (generic), `too_many_requests` 429 (keeps `Retry-After`), `server_error` 500. More specific codes come from exceptions and middleware that render themselves: `session_expired` 401, `privilege_escalation` 403, `edit_conflict` 409, `last_super_admin` and `role_in_use` 422, `password_confirmation_required` 423. The login throttle now uses `too_many_requests` too.
- **No leaks:** messages for 401, 403, 404, 405, 419, 429 and 5xx are fixed, generic texts. The framework's 404 message names model classes and is never passed through. With `APP_DEBUG=true` (development only) a `debug` block with the exception class, message, file, line and the first 20 trace lines is added to 5xx errors; the top-level message stays generic.
- **Edit conflicts (409):** resources expose `updated_at`. An update that sends the `updated_at` it loaded is checked by `OptimisticLock` inside the save transaction, on a row read with `lockForUpdate()`. If the record changed since, the answer is 409 `edit_conflict` with `current_updated_at`. Sending no `updated_at` skips the check. Timestamps have one-second precision.
- **OpenAPI docs:** dedoc/scramble generates the document for the `api/admin/v1` routes at `/docs/api` (page) and `/docs/api.json`. Outside the `local` environment the `viewApiDocs` gate requires the `system.api_docs` permission (a new core permission; Super Admin holds it). The page uses Scramble's Scalar renderer, **self-hosted**: Scramble's other renderers load scripts from unpkg or jsDelivr, which breaks hard rule 3. `npm run build` copies `@scalar/api-reference` (MIT) to `public/build/vendor/scalar/standalone.js`, which ships in the release zip; the Scalar proxy and Scalar-hosted fonts are switched off.

## Consequences
- New list endpoints extend `ListRequest`, use `QueryBuilder` with allow-lists and `Pagination::paginate()`, and return an `ApiResource` collection.
- New update endpoints accept `updated_at` and call `OptimisticLock::check()` in their transaction.
- The docs page adds a 4.7 MB script to `public/build`, loaded only on `/docs/api`, never by the admin SPA.
- Task 0.10 replaces the hand-written resources with laravel-data classes and generated TypeScript types; the envelope and error format stay as they are.
