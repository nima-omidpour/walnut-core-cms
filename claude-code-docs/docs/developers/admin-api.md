# Admin API guide

`/api/admin/v1` is the JSON API the admin panel uses.

## The reference

The OpenAPI reference is generated from the code and served at **`/docs/api`**. Outside the local environment it needs a signed-in user with the `system.api_docs` permission. The reference page is self-hosted; run `npm run build` once so its script exists.

To write the specification to `api.json`:

```bash
php artisan scramble:export
```

The generated reference is authoritative for request and response shapes. Rules per endpoint (permissions, refusals) are in [04 Admin API](../04-admin-api.md).

## Authentication

The API uses a session cookie (Sanctum SPA mode) from the same site. There are no API tokens yet, so it is not meant for other servers or mobile apps.

1. `GET /sanctum/csrf-cookie`
2. `POST /admin/login` with `login` (email or mobile number) and `password`, sending the `X-XSRF-TOKEN` header from the cookie.
3. If the answer is `{ "two_factor": true }`, `POST /admin/two-factor-challenge` with `code` or `recovery_code`.
4. Call the API with the session cookie. Browsers must send credentials and the CSRF header on writes.

`GET /api/admin/v1/me` returns the user and their permissions.

Some actions need a recent password confirmation. They answer **423**; call `POST /admin/confirm-password` with `password`, then repeat the request.

## Shapes

```http
GET /api/admin/v1/entries?filter[type]=post&filter[status]=draft&sort=-updated_at&include=author&page[number]=1&page[size]=25
```

```json
{ "data": [], "meta": { "current_page": 1, "per_page": 25, "total": 0, "last_page": 1 }, "links": { "prev": null, "next": null } }
```

Errors are always `{ "message": "...", "code": "..." }`; validation errors add `errors`.

| Status | `code` |
| --- | --- |
| 400 | `invalid_query` |
| 401 | `unauthenticated`, `session_expired` |
| 403 | `forbidden`, `privilege_escalation`, `two_factor_setup_required` |
| 404 | `not_found` |
| 409 | `edit_conflict` |
| 419 | `csrf_token_mismatch` |
| 422 | `validation_failed`, `invalid_transition` |
| 423 | `password_confirmation_required` |
| 429 | `too_many_requests` (see `Retry-After`) |

- Page size is 25 by default and at most 100.
- The limit is 120 requests per minute per user.
- Send back `updated_at` when saving; a 409 means someone saved in between.
- Only allow-listed filter, sort and include names work.
- Secret settings are write-only.

## Adding endpoints

1. Register the route with `AdminApi::routes()` and give it a `can:` middleware.
2. Validate with a Form Request (extend `ListRequest` for lists).
3. Put the work in an Action; keep the controller thin.
4. Return a laravel-data class. Add `#[TypeScript]` and run `php artisan typescript:transform` if the admin uses it.
5. For core endpoints, add a row to `tests/Support/PermissionMatrix.php` and document it in [04 Admin API](../04-admin-api.md).

Breaking changes go in `/v2`; `v1` only gains fields and endpoints.
