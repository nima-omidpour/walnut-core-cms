# 0010 Security hardening and accepted risks

## Context
docs/07 "Security" lists the acceptance criteria for v1.0. Earlier tasks covered most of them as they built each feature (auth, uploads, sanitiser, page cache, installer). Task 2.5 walks the whole section once, adds what no feature owned, reviews every policy against the permission matrix, and records here what is knowingly left open.

## Decision
- **Headers:** `App\Core\Security\Http\Middleware\SecurityHeaders` is the outermost global middleware, so installer redirects and early refusals carry the headers too. Every response gets nosniff, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN` and `Permissions-Policy: camera=(), microphone=(), geolocation=()`. `X-Powered-By` is removed. A header a route set itself is kept; the installer, for example, keeps `DENY` and `no-referrer`.
- **CSP:**
  - `/admin`, `/api/admin/*` and `/install` get the strict CSP from docs/07. If the media disk lives on another origin, that origin is added to `img-src`.
  - Every other response gets `object-src 'none'; base-uri 'self'; frame-ancestors 'self'`.
  - The Vite build has no inline script and no `eval`. The admin sets Zod to `jitless`, so Zod never tries `new Function`.
  - While `npm run dev` runs (`public/hot`), the admin CSP is not sent, because the dev server's scripts and inline React-refresh preamble would be blocked. The release build refuses to package `public/hot`.
- **HTTPS:**
  - A new settings group, `security`, holds `force_https` and `hsts`. Admins change it with `settings.update`.
  - Both settings can be switched on only from a request that is itself HTTPS, which proves the certificate and the proxy setup work. They can always be switched off.
  - `ForceHttps` is global middleware that runs after `TrustConfiguredProxies`. It answers 301 for GET and HEAD and 308 for other methods.
  - HSTS is `max-age=31536000`, with no `includeSubDomains` and no preload.
- **Absolute URLs:** in production, once installed, `URL::forceRootUrl(APP_URL)` is set, plus `forceScheme('https')` when APP_URL uses https. Links, canonicals and redirects never take the `Host` header, including the subdomains that TrustHosts lets through.
- **SSRF:** `App\Core\Security\Http\SafeFetcher` is the only allowed way to fetch a URL chosen by a user, a plugin or a remote server:
  - HTTPS on port 443 only, and no credentials in the URL.
  - All resolved addresses must be public. It uses `FILTER_FLAG_GLOBAL_RANGE` and also refuses multicast and IPv4 embedded in IPv6 (mapped, NAT64, 6to4).
  - curl is pinned to the checked IP with `CURLOPT_RESOLVE`.
  - At most three redirects, each checked again.
  - 10 s timeout, a size cap enforced while the body streams in, and no proxy from the environment.
  - Nothing uses it yet. oEmbed, import from URL, the updater (3.9) and plugin downloads must.
- **Log redaction:** every log channel has the `RedactLogSecrets` tap. It masks context and extra values whose key names a secret, plus bearer tokens and `password=`-style pairs in messages. Secret parameters are marked `#[\SensitiveParameter]`: login, reset, confirm and installer token checks, settings encoding, and the database password.
- **Retention:** these run daily from the scheduler:
  - `activitylog:clean` (365 days)
  - `auth:clear-resets`
  - `queue:prune-failed --hours=720`
  - `model:prune` (Prunable models, such as form submissions in 3.4)

  The older jobs still run: chunked uploads hourly and the 404 log daily.
- **Media probe:** `ProbeMediaFolder` runs hourly as a queued job. It writes a random-named `.php` file into the media folder, requests it from APP_URL and deletes it. The file prints a marker that is split in its source, so the marker appears only if PHP ran it.
- **Health card:** it warns when:
  - debug is on (anywhere, not only in production);
  - `APP_ENV` is not `production`;
  - the installer is unlocked, or its token or key files are left over;
  - `APP_URL` is not https;
  - the media probe saw PHP run.

  Each of these lines carries a hint on how to fix it.
- **Wrong document root:** the project root has an `.htaccess` that denies everything and says why. The release build requires it.
- **Settings list:** `GET /settings` returned 200 with an empty list to users without any settings permission. It now needs `settings.viewAny`: `settings.view` or `settings.scripts`.

## Policy review (task 2.5)
Every `/api/admin/v1` route has `auth:sanctum` and a `can:` check. The exceptions are `me` (open by design) and `dashboard` (`DashboardPolicy::viewAny` is always true; each card checks its own permission). Object-level rules match docs/07:
- Authors edit, trash and publish only their own entries and media.
- Chunked uploads belong to their starter.
- Users and roles cannot be managed above the actor's level. Escalation and the last-Super-Admin rule are enforced in the Actions (`PrivilegeGuard`).

**Open for the owner:** `tests/Support/PermissionMatrix.php` has rows for users, roles, entries and taxonomies only. 34 routes are missing, so `PermissionMatrixTest` ("has a matrix entry for every route") fails until they are added. Adding the rows also needs fixtures for `{media}`, `{folder}`, `{upload}`, `{menu}`, `{redirect}`, `{notFoundLog}` and `{group}` in `matrixUri()`; for media and uploads, the record must belong to the actor.

| Routes | Permission |
| --- | --- |
| `media.index`, `media.summary`, `media.show`, `media.folders.index` | `media.view` |
| `media.store`, `media.uploads.store`, `media.uploads.chunk`, `media.uploads.complete`, `media.uploads.destroy` | `media.upload` |
| `media.update` / `media.destroy` (own file) | `media.update` / `media.delete` |
| `media.folders.store`, `.update`, `.destroy` | `media.folders` |
| `menus.index`, `.store`, `.locations`, `.show`, `.update`, `.destroy`, `.items` | `menus.manage` |
| `redirects.index`, `.store`, `.bulk`, `.import`, `.update`, `.destroy`, `not-found-log.index`, `.clear`, `.destroy` | `redirects.manage` |
| `settings.index`, `settings.update` (`general`) | `settings.view`, `settings.update` |
| `settings.scripts.update` | `settings.scripts` |
| `dashboard` | open to signed-in users (`openToSignedInUsers`) |

## Accepted risks
1. **The public CSP does not restrict scripts.** Header and footer scripts let owners add third-party code, so a script allow-list would break sites. The default theme ships no JavaScript, so it has nothing to put a nonce on. A theme that adds scripts gets a nonce once the public CSP is tightened (`Vite::useCspNonce()`).
2. **The admin allows inline styles** (`style-src 'unsafe-inline'`). Radix and Tiptap position elements with style attributes. Scripts stay strict.
3. **Files served directly by the web server** (`public/build`, `public/media`) do not pass through PHP and get only what `.htaccess` adds: nosniff in the media folder. Build files are hashed JS and CSS. Media files cannot run (probe), and SVG is blocked.
4. **HSTS outlives the certificate.** Once on, a lapsed certificate locks visitors out for up to a year. The setting needs HTTPS to switch on, and its hint says so. There is no preload and no `includeSubDomains`.
5. **Self-requests skip certificate checks.** The media probe and the installer self-test request the site's own APP_URL without verifying the certificate (they only search the body for a marker), and they need hairpin routing. Where the host blocks it, the probe line is left off the health card, and the installer cannot finish (ADR 0009).
6. **For a moment, a probe `.php` file sits in the media folder.** Its content is fixed, its name is random (24 hex characters), and it is deleted in a `finally` block. Running it only prints the marker.
7. **SafeFetcher needs the curl extension and port 443.** IPv6 addresses come from `dns_get_record`. Where that is missing, only IPv4 is resolved, and curl is still pinned to a checked address. Hosts that allow outbound traffic only through a proxy cannot fetch at all.
8. **Log redaction is pattern-based.** A secret in free text under an unexpected name can slip through. The real defence is not logging secrets. Redaction is the net.
9. **Production warnings show in development.** The health card warns about debug, `APP_ENV` and HTTPS on a development machine. That is intended: the card is the production checklist.
10. **Anyone with `content.view` can read every entry in the admin,** drafts of other authors included. The team is trusted to read; it is not trusted to edit. The public site never shows drafts.
11. **Same-level management is allowed.** A user may edit or delete another user at the same level (an Admin another Admin). docs/07 forbids only higher levels, and the last Super Admin is protected.
12. **Deferred to their own tasks:**
    - 2FA (3.6)
    - backups and restore tests (2.7)
    - signed updates and safe zip extraction (3.9)
    - log viewer (3.10, done: ADR 0017)
    - public forms, CSV export and submission retention (3.4, done: ADR 0019)
    - the activity log screen (2.6)
    - the pre-v1.0 external review

## Consequences
- New server-side fetches must go through `SafeFetcher`. A grep for `Http::` outside `Installer` and `ProbeMediaFolder` in review catches mistakes.
- After deploying, an owner on HTTPS should open Settings → Security over https:// and turn on Force HTTPS, then HSTS once HTTPS has been stable.
- The health card can show the probe line only after the scheduler and queue have run once.
