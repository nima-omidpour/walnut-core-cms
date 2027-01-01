# 07 SEO, performance and security (acceptance criteria for v1.0)

## SEO
- Every public URL is server-rendered with title, description, canonical, robots, Open Graph and JSON-LD from one `<x-seo>` component; editors can override all of them.
- Changing a slug creates a 301 redirect automatically; 404s are logged and suggested as redirects. (Task 1.17: for published entries and for categories and tags. The new address loses any redirect from it, and redirects that led to the old address now lead to the new one. When the person who changes the slug may not manage redirects, a redirect on the new address that leads elsewhere stays, unused while the page is live.)
- Sitemap index plus chunked sitemaps (max 50,000 URLs each) rebuilt by a queued job on publish, served as static files.
- **Sitemaps and robots.txt (task 1.18):** `BuildSitemaps` writes `public/sitemap.xml` (the index) and `public/sitemap-N.xml` (50,000 URLs at most each) through temporary files and renames, so a crawler never reads half a file. The queued `BuildSitemapsJob` runs after an entry is published, unpublished, trashed, restored or saved and after a term is saved (one waiting job covers a burst of saves), and once a day from the scheduler; `php artisan sitemap:build` runs it at once. Listed: the home page, `/blog`, published pages and posts of every language that is on, and categories and tags with a published post. Left out: `noindex` entries and terms, drafts, scheduled and trashed entries. `/robots.txt` is served by the app from the `seo.robots_txt` setting (default: `Disallow` for `/admin`, `/api` and `/search`) with a `Sitemap:` line built from `APP_URL` unless the text has one; there is no static `public/robots.txt`.
- Paginated archives use `?page=N` with self-canonicals; pages past the end return 404.
- **Public URLs (task 1.15):** pages at `/{slug}` (flat; parents appear only in breadcrumbs), posts at `/blog/{slug}`, all posts at `/blog`, archives at `/category/{slug}`, `/tag/{slug}`, `/author/{id}` and `/archive/{jalali year}[/{month}]` (e.g. `/archive/1405/09`), search at `/search?q=`. The home page shows the latest posts or the page chosen in the reading settings; that page's own address redirects (301) to `/`. `?page=1` redirects to the address without it; a `page` that is not a whole number is a 404. Words used by these routes and by the system (`admin`, `api`, `blog`, `category`, `search`, ...; `EntryUrl::RESERVED_PAGE_SLUGS`) are never given to a page as its slug. Author and date archives without posts are 404s. Search pages are `noindex`. Every 404 outside the admin and its API uses the theme's `404` view. While maintenance mode is on, visitors who are not signed in get the theme's `maintenance` view with 503 and `Retry-After`.
- **Languages (ADR 0020):** the main language has no prefix, additional ones live under `/ar`, `/en`; one that is off is a 404. A page prints `hreflang` links for its published translations plus `x-default`, unless its canonical points elsewhere. `ar`, `en` and `fa` are reserved page slugs. Publishing, moving or unpublishing a translation also clears the cached pages of its siblings.
- Breadcrumbs rendered visibly and as BreadcrumbList JSON-LD; Article schema on posts; Organization schema from settings.
- **SEO head (task 1.16):** `BuildSeoPage` makes one `SeoPage` per public view and `<x-seo>` prints it. Title: the editor's SEO title as-is, else `Title | Site name` (home: `Site name | Tagline`). Description: SEO description, else the summary (home: the Search engines setting, else the tagline), as plain text cut to 300 characters. Canonical: the editor's, else the page's own address (with `?page=N` past page 1; a term's own canonical and SEO title apply on its first page only). Robots: the editor's choice; search pages are `noindex, follow`. Sharing image: the entry's own, then the featured image, then the site default, then the logo. JSON-LD: Organization or Person and WebSite on the home page, BlogPosting on posts, BreadcrumbList wherever breadcrumbs show, FAQPage inside each FAQ block. JSON is escaped so `</script>` in content cannot close the tag. The `seo.page` filter (docs/10) can change the result.
- Images always have width and height, alt-text prompts in the uploader, `srcset` + WebP, lazy loading below the fold.

## Performance targets (typical Iranian shared host)
| Metric | Target |
| --- | --- |
| Cached page TTFB | under 200 ms |
| Uncached page TTFB | under 600 ms |
| Public page JS (default theme) | under 30 KB gzipped |
| Lighthouse mobile performance, default theme | 90 or higher |
| Queries per public page | 15 or fewer, no N+1 |
| Admin list API response | under 300 ms for 10,000 entries |

How: guest full-page cache invalidated by events, `php artisan optimize` in deploy, OPcache, indexed queries, queued image conversions.

**Measured (task 2.4)** with `scripts/perf/run.sh` against 10,000 posts, 300 pages, 250 terms and 500 images (SQLite, OPcache, no `php artisan optimize`, a development machine; a shared host is a few times slower):

| Metric | Result |
| --- | --- |
| Queries per public page | 10–14 with an empty cache, 7–10 warm; no query repeated per item. A guest page-cache hit costs 1 |
| Uncached page TTFB (HTTP) | about 20–28 ms median |
| Cached page TTFB (HTTP, `X-Page-Cache: HIT`) | about 10 ms median |
| Admin list API, 10,000 entries | 25–55 ms (9–13 queries) |
| Lighthouse mobile, default theme | performance 100 on home, post, page and category; accessibility and best practices 100 |

What the pass changed: settings are cached as one entry for all groups (one cache read per request, one query when empty; before, one read, query and write per group); an entry's content images are loaded in one query before rendering, and the media resolver remembers images for the request (before, one query per image block); new indexes on `entries` (public lists, the scheduler, the admin list) and `media`; list tie-breaks follow the sort direction so MySQL can read the order from the index; the first card image on list pages is not lazy-loaded (it is usually the largest element on screen). Models are strict outside production, so lazy loading (N+1) throws in development and in every test.

Re-run: `scripts/perf/run.sh seed`, then `measure`, `measure --cold`, `PAGE_CACHE=true scripts/perf/run.sh measure`, `dump <uri>` or `ttfb`. It uses its own SQLite file and storage folder and refuses to run against any other database.

## Security

Every point below is an acceptance criterion. A task that touches one of these areas is not done until its points hold and are covered by tests.

### Threat model (short)
- **Assets:** admin accounts, site content, visitor form data (personal data), the hosting account itself.
- **Attackers:** anonymous visitors (credential stuffing, upload-to-RCE, stored XSS through forms, cache poisoning); low-privilege users (Author, Editor) trying to escalate; malicious or compromised plugins, themes and update packages; other accounts on the same shared server.
- **Environment:** shared hosting gives us no WAF, no control over PHP-FPM or Apache, often a wrong document root, and sometimes a domestic CDN or reverse proxy (such as ArvanCloud) in front of the site.
- **Rule of thumb:** an XSS in the admin, a PHP file uploaded into a web path, or an unsigned update all mean a full site takeover. Treat these three paths as critical.

### Authentication and sessions
- Laravel defaults stay on: CSRF, hashed passwords, encrypted cookies. Never add `/api/admin/*` or login routes to the CSRF exception list.
- Session ID is regenerated on login and on privilege change. Logout invalidates the session and regenerates the CSRF token.
- **Session timeout:** idle timeout 60 minutes (`SESSION_LIFETIME`) and absolute timeout 12 hours (middleware). Both are configurable. "Remember me" is off by default for the admin.
- **Cookies:** `HttpOnly`, `SameSite=Lax`, `Secure` whenever the site runs on HTTPS. Each install gets a unique session cookie name.
- **Password policy:** at least 12 characters, no composition rules, checked against a bundled common-password list (a permissive-licensed list such as SecLists, MIT). Do **not** use `Password::uncompromised()`: it calls a foreign API (haveibeenpwned.com), which breaks hard rule 3 and is often unreachable from Iranian hosts.
- **Hashing:** bcrypt (cost 12) by default, argon2id where the host supports it. bcrypt only reads the first 72 bytes and a Persian character takes 2 bytes in UTF-8, so under bcrypt reject passwords longer than 72 bytes with a clear message. Never truncate them silently.
- **Login throttling:** 5 attempts per minute per IP and 5 per minute per account. After 10 failures on one account in 15 minutes, apply a 15-minute cooldown and email the account owner. Never lock an account permanently, because that lets anyone lock out the admin. The limits belong to the account, whatever spelling, email or mobile number was typed; an IPv6 client is counted by its /64 network; an attempt is counted before the password is checked, so parallel requests do not get around it. A trusted device has limits of its own and a password reset ends the cooldown, so a stranger cannot keep the owner out.
- **No user enumeration:** login, password reset and "forgot password" return the same message and take similar time whether or not the account exists.
- **Password reset:** tokens expire after 60 minutes, work once, and are throttled. A successful reset ends all other sessions and remember tokens.
- **Security notifications:** email the user when their password, email address or 2FA settings change, and on login from a new device if that is enabled.
- **Password confirmation** (Laravel `password.confirm`, 15-minute window, API returns 423) before these actions: changing your own email, password or 2FA; managing users and roles; editing script injection; starting, downloading or restoring backups; installing plugins or themes; running the updater; viewing logs.
- **2FA (TOTP):** secrets and recovery codes are encrypted at rest. A code is accepted once only (no replay within its time window) and 2FA attempts are throttled like logins; after 20 wrong app codes on one account in 24 hours the cooldown is 12 hours (recovery codes have separate limits and still work). 2FA is required for the Admin role by default. Trusted-device cookies are signed, expire after 30 days and are revoked when the password changes.

### Authorisation
- Every admin route has a Policy check, including object-level checks: an Author edits only their own entries, and an Editor cannot touch users.
- **Permission matrix test:** one test walks `Route::getRoutes()` for `/api/admin/v1/*` and fails if any route lacks an authorisation test for a user without the permission. A new route can then never ship unprotected by accident.
- Bulk actions authorise every ID separately. IDs the user may not touch are reported back, never silently processed.
- **No privilege escalation:** a user cannot grant a role or permission they do not hold, cannot edit or delete a user with a higher role or with a permission they lack (setting that account's password would give it to them), and the last Super Admin cannot be deleted, demoted or locked.
- **Mass assignment:** input reaches models only through validated laravel-data objects or Form Requests. Never pass `$request->all()` or `$request->input()` straight into `create`/`update`. Enable `Model::shouldBeStrict()` outside production.
- Restoring a published or scheduled entry from the trash brings it back as a draft when the person may not publish it.
- **Lists in requests:** item rules (`ids.*`) are added only when the list is within its `max` (`App\Core\Api\Support\ItemRules`), because Laravel runs them for every item even after `max` has failed.
- Drafts, scheduled and trashed entries are never reachable on the public site. Preview uses a signed URL that expires after 30 minutes and is tied to the user. Preview responses send `noindex` and are never cached.
- Scramble docs (`/docs/api`) require the `system.api_docs` permission in production. Never install Telescope, Debugbar or Ignition-with-sharing in production builds.

### Content, input and output
- **Rich text and block HTML:** sanitised server-side with an allow-list using `symfony/html-sanitizer` (MIT), both on save and before render. Do not use HTMLPurifier: it is LGPL (copyleft).
- **URLs** in links, buttons, CTAs, menu items, redirects and social links accept only `http`, `https`, `mailto`, `tel` and relative paths. Reject `javascript:`, `data:` and `vbscript:`, including encoded and mixed-case forms. Links with `target="_blank"` get `rel="noopener noreferrer"`.
- **Blade:** always use `{{ }}`. `{!! !!}` is allowed only for sanitiser output, the permission-gated HTML block, and script injection. CI greps for any other `{!!` use and fails.
- **JSON-LD** is encoded with `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE`, so a title containing `</script>` cannot break out of the script tag.
- **React admin:** no `dangerouslySetInnerHTML`. Rendered previews go in a sandboxed `<iframe>`. ESLint rule `react/no-danger` set to error.
- **Raw HTML features are full site control.** The HTML block (`content.html`) and header/footer script injection (`settings.scripts`) belong to the Admin role only by default. Every change is logged with the before and after values, in reusable blocks and page templates too, and script injection needs password confirmation.
- **SQL:** use Eloquent or the query builder only, with bound parameters. Never interpolate user input into `DB::raw`, `whereRaw` or `orderByRaw`. Sorts, filters and includes are allow-listed (`allowedSorts`, `allowedFilters`). Strip MySQL boolean-mode operators from search input before building FULLTEXT queries.
- **Video block:** stores the provider and video ID from an allow-list of providers (configurable, such as Aparat) and builds the iframe itself. It never stores raw embed code.
- **Server-side fetching** (oEmbed, import image from URL, updater, plugin download) uses HTTPS only, blocks private, loopback and link-local addresses after DNS resolution (SSRF), and sets a 10-second timeout and a size cap. The translation service (ADR 0021) goes through the same checks with a 45-second timeout and no redirects; its key is a secret setting that is forgotten when the address changes.
- **Redirects:** `to_path` must be a relative path or an `http(s)` URL. Loops and chains longer than one hop are rejected on save. (Task 1.17: protocol-relative `//host`, backslashes and control characters are refused too; a redirect is looked up only for a GET or HEAD that would otherwise be a 404, so it never hides a live page; the visitor's query string is kept when the target has none. Slug changes flatten existing redirects instead of chaining them.)

### Public forms
- A page that contains a session CSRF token must never enter the guest page cache. Choose one approach per install and test it: pages with forms bypass the cache, **or** the form endpoint is CSRF-exempt and protected by honeypot, minimum fill time and rate limiting. Never cache a shared CSRF token. (Task 3.4, ADR 0019: the second approach. `POST /forms/{form}` takes no token and no session; it also checks the `Origin` header and has a daily limit.)
- **Security question (captcha):** every public form asks a small Persian sum («۷ + ۳ چند می‌شود؟»), on unless an editor turns it off in the form's settings. It is self-hosted and needs no session, JavaScript or foreign service: the question travels as a signed token (HMAC with `APP_KEY`, bound to the form, valid `walnut.forms.captcha_seconds` = 2 days, longer than the page cache keeps a page) and each token works once (a cached page is served with a new token for its question each time, `PageCache\FreshText`), right or wrong answer (recorded in the cache). Persian and Arabic digits are accepted. The JSON answers carry a fresh question. (`FormCaptcha`.) On a form that asks the question, the honeypot does not decide: browser autofill and form-filler extensions fill it too, and a person must see a real error instead of a fake success that drops their message. The honeypot's silent fake success applies only to forms with the question turned off.
- **Spam and abuse:** honeypot field, rate limit of 5 submissions per minute and 100 per day per IP (per /64 for IPv6), ceilings for all visitors together (`FORMS_MAX_PER_HOUR` for one form, `FORMS_MAX_PER_DAY` for the site, `FORMS_MAX_ATTACHMENTS_MB` for stored files), server-side validation against the stored form schema, unknown fields dropped, a size limit per field.
- **Email notifications:** visitor input never goes into mail headers. Reply-To is set only from a validated email field.
- **CSV export:** cells that start with `=`, `+`, `-`, `@`, tab or carriage return are prefixed with `'` (prevents CSV/formula injection), and so are formula signs after a semicolon, tab or line break, where Excel may start a new cell.
- Submissions store IP and user agent for spam control only, and are pruned after a configurable retention period (default 180 days) with `model:prune`.

### Uploads and media
- **Two checks must agree:** the extension is on the allow-list **and** the MIME type detected from file content (`finfo`) matches it. The client-sent MIME type is ignored.
- **Default allow-list:** jpg, jpeg, png, gif, webp, avif, pdf, mp4, webm, mp3, plus common office documents. It is configurable.
- **Always blocked**, whatever the settings say: `php*`, `phtml`, `phar`, `pht`, `shtml`, `cgi`, `pl`, `py`, `exe`, `sh`, `html`, `htm`, `js`, `.htaccess`, `.user.ini`, and any name containing a null byte. Every dot-separated part of the name is checked, so `shell.php.jpg` is rejected.
- **Stored names** are random (ULID). The original name lives only in the database and is escaped on output.
- **Images** are re-encoded through intervention/image. This strips EXIF data (including GPS location) and breaks polyglot files. Image dimensions are read from the file's structure before decoding (`ImageSize`: a strict JPEG marker walk, every frame of a GIF or WebP; AVIF sequences are refused), and anything over 40 megapixels in all frames together is rejected, because a decompression bomb would exhaust the 1 GB memory limit on a shared host.
- **Public media folder:** the installer writes an `.htaccess` there that turns off script execution and directory listing (`Options -Indexes`, `RemoveHandler`/`RemoveType` for PHP and CGI, a `<FilesMatch>` deny for script extensions; no `-ExecCGI`, which many shared hosts refuse in .htaccess with a 500 error for the whole folder) and sends `X-Content-Type-Options: nosniff`. The system health check places a harmless probe `.php` file in that folder, requests it over HTTP, and raises a red alert if it executes. The app also rewrites that `.htaccess` before every upload if it is missing or changed (`ProtectMediaFolder`). Nginx ignores `.htaccess`: on a VPS the same rules go in the server config for `/media`.
- **SVG is blocked by default.** It can be enabled only through the `media.upload_svg` permission and only with a sanitiser that has a permissive licence. Check the licence first: the most common PHP SVG sanitiser is GPL. Enabled SVGs are served with `Content-Security-Policy: sandbox` and used only through `<img>`, never inlined.
- **Chunked uploads:** chunks go to non-public storage, and the total size is enforced on the server (not trusted from the client). Each user has a cap on in-flight uploads, and orphan chunks are deleted by a scheduled job after 24 hours.
- **Room:** the library (`MEDIA_MAX_STORAGE_MB`, 20 GB), one person's uploads in 24 hours (`MEDIA_MAX_DAILY_MB`, 2 GB) and the server's free space (`MEDIA_MIN_FREE_MB`) are limited (`StorageRoom`), so uploads cannot fill the disk.
- **Private files** (form attachments, exports, backups) live on a non-public disk and are downloaded through an authorised controller, never a public URL.

### Guest page cache
- Only these responses are cached: GET or HEAD, from a visitor who is not logged in, status 200, with no `Set-Cookie`. Cacheable routes do not start a session for guests.
- **Cache key:** scheme, validated host, path, and allow-listed query parameters (such as `page`). Other parameters (`utm_*` and the like) are ignored. The host is checked by `TrustHosts` against `APP_URL`, so a forged `Host` header cannot poison the cache.
- Logged-in users, previews and search results always bypass the cache.
- **How it works (task 1.19, `app/Core/PageCache`):** public routes run `site.session`, `site.maintenance`, then `site.cache` (search has no `site.cache`; previews are other routes). The `web` group's `StartSession`, `ShareErrorsFromSession`, `EnforceSessionTimeouts` and `PreventRequestForgery` are removed from these GET-only routes; `site.session` runs the session middleware only when the request carries a session or `remember_*` cookie. So a first-time guest gets no cookie at all, and only such session-less GET responses are stored (also: status 200, HTML, no cookie set or queued, no `no-store`, at most 2 MB, no `_token` or `csrf-token` field in the HTML). A visitor with a session who is not signed in is served stored pages; a signed-in user always bypasses. The key is the scheme, the `APP_URL` host (requests for any other host, port or base path are never cached or served from the cache), the decoded path and the `walnut.page_cache.query` parameters (`page`); a `page` that is not a whole number bypasses. One address per page is stored: a `?page=` the page does not use, or another spelling of a slug the database also accepts, is answered but not stored. Page links in lists are built from `APP_URL` and carry no other parameters. `X-Page-Cache` says `HIT`, `MISS` or `BYPASS`. A hit costs one query (the maintenance-mode setting, checked before the cache).
- **Store and invalidation:** `walnut.page_cache.store` (`PAGE_CACHE_STORE`): the `pages` file store (`storage/framework/cache/pages`) by default, `redis` on a VPS (with `noeviction` or a `volatile-*` policy). TTL `PAGE_CACHE_TTL`, default one day. On by default except when `APP_ENV=local`. No cache tags are needed: each page records when it started rendering and its tags (`site` always; `entry:{id}` for the entry, its parent pages and its terms as `term:{id}`; `lists` and the term for lists). Invalidating a tag stores the time; a page is stale when any of its tags was invalidated after it started rendering, so a change committed during a render is never kept. What invalidates: a publicly visible entry saved, published, unpublished, scheduled, trashed or restored makes `entry:{id}` and `lists` stale (and `site` when a menu links to it and its address changed); drafts and other hidden entries cost nothing. A term saved or deleted makes `term:{id}` and `lists` stale. Settings saved, a menu changed, a module enabled or disabled, media updated or deleted, or a user's name changed make every page stale. After a deploy or theme change run `php artisan page-cache:clear`. The hourly `page-cache:prune` deletes expired files, and the oldest above `PAGE_CACHE_MAX_PAGES` (20,000).

### HTTP headers and transport
- **All responses:** `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`.
- **Admin CSP (strict):** `default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`. The Vite build must not emit inline scripts or use `eval`. The `/admin` page also allows, in `img-src` only, the origin of the map a module gives a field (ADR 0024).
- **Public CSP:** at least `object-src 'none'; base-uri 'self'; frame-ancestors 'self'`. The default theme's own scripts carry a nonce. A full public CSP is optional, because script injection lets site owners add third-party code.
- **HSTS** (`max-age=31536000`, no preload by default) is switched on only after the app confirms that HTTPS works. Turning it on during an HTTP-only install would lock visitors out. A "force HTTPS" setting redirects HTTP to HTTPS.
- **Trusted proxies:** configure only known CDN or proxy IP ranges (such as ArvanCloud's), set through env or settings. Never use `*` unless the proxy strips client-supplied `X-Forwarded-*` headers. Rate limits and logs must see the real client IP, not the CDN's. Only `X-Forwarded-For` and `X-Forwarded-Proto` are read, even from a trusted proxy; the CDN must pass on the original `Host` header.
- **Absolute URLs** (password reset links, emails, sitemaps, canonicals) are built from `APP_URL`, never from the request's `Host` header. This prevents password-reset link poisoning.

### Installer, updater, plugins and themes
- **Installer:** runs only when the install lock file is absent. It asks for a one-time setup token that it writes to `storage/app/install-token.txt`, which the owner reads in cPanel File Manager. This stops a stranger who finds a fresh upload first from claiming the site.
- The installer generates `APP_KEY`, sets `APP_ENV=production` and `APP_DEBUG=false`, writes `.env` with mode 0640 or stricter, then locks itself. After that, installer routes return 404.
- **Updates are signed:** each release zip carries an Ed25519 signature (libsodium is built into PHP). The public key ships inside the app, and the updater verifies the signature before extracting. A checksum downloaded from the same server is not enough on its own.
- **Safe zip extraction** (updates, plugins, themes, backups): reject absolute paths, `..` segments and symlinks; cap the entry count and the uncompressed size (zip bomb); extract to a staging folder, then swap it in. Take a backup before every update.
- **Plugins and themes run with full app privileges.** There is no sandbox, and Blade is PHP. Zip install therefore needs the `system.extensions` permission, password confirmation, and either a valid publisher signature or an explicit "unsigned code" warning. The `CMS_ALLOW_EXTENSION_UPLOAD=false` setting turns uploads off completely.

### Secrets, backups, logs and personal data
- **Secrets in settings** (SMTP password, SMS and storage API keys) use the `encrypted` cast. The API never returns them: these fields are write-only and come back as `"••••"` or `has_value: true`.
- **Backups:** encrypted zips (AES-256) whose password comes from `BACKUP_ARCHIVE_PASSWORD`, which is never inside the backup. They are stored on a non-public disk. Downloads require password confirmation and are logged. Off-site copies go to domestic S3-compatible storage. Pruning keeps the first backup of each of the last 14 days, so backups started by hand cannot push them out.
- **`APP_KEY` must be backed up separately** (the restore guide says so). Without it, encrypted columns such as 2FA secrets and settings secrets cannot be recovered.
- **Restore is tested:** CI restores a backup into a fresh database at least once per release.
- **Logs:** the application log and the activity log never contain passwords, tokens, 2FA secrets or full form submissions. Use `#[\SensitiveParameter]`, model `$hidden`, and activitylog `logExcept`. The log viewer needs the `system.logs` permission.
- **Production checks:** the health screen shows a red warning if `APP_DEBUG=true`, `APP_ENV` is not `production`, the installer is unlocked, HTTPS is missing, or the cron job is not running. Error pages never show stack traces.
- The `not_found_log` table has a row cap, truncates long paths, and only logs a rate-limited number of new rows per IP, so bots cannot flood the database: 10 new rows a minute per client, and 1,000 a day above the 5,000 the daily job keeps.

### Shared-hosting hardening
- **Document root must point to `public/`.** Many cPanel hosts serve `public_html` and do not let you change this. The supported layout for them puts the app above `public_html` and only the contents of `public/` inside it. A root `.htaccess` that denies everything is a fallback for wrong uploads.
- **Compression and browser caching:** `public/.htaccess` compresses text responses and lets browsers keep static files (their addresses change with their content). Pages get no lifetime there. Nginx ignores it: on a VPS the same rules go in the server config.
- **Installer self-test:** the installer requests `/.env`, `/storage/logs/laravel.log` and `/composer.json` over HTTP and **refuses to finish** if any of them is readable.
- **File permissions:** 0644 for files, 0755 for folders, `.env` at 0640 or stricter. Never use 0777, even if a host's guide suggests it.

### Process
- **CI runs:** `composer audit`, `npm audit --audit-level=high`, a secret scan (gitleaks, MIT) and a licence check. Each one fails the build.
- **CI greps (fail on match):** `{!!` outside the allow-listed views, `dangerouslySetInnerHTML`, `$request->all()` passed to `create`/`update`/`fill`, and variable interpolation inside `*Raw(` calls.
- **`SECURITY.md`:** a private disclosure address, the list of supported versions and the response times.
- **Patching:** a regular monthly patch release. Critical security fixes ship out of cycle within 72 hours, and the admin dashboard shows a warning when a security release is available.
- **Before v1.0:** a full security review against this section (Opus 5.5, plus an external penetration test if the budget allows). Findings are fixed or recorded as accepted risks in an ADR.

### Status (task 2.5)
ADR 0010 records where each point lives and what is accepted. In short:
- **Headers and CSP:** the `SecurityHeaders` global middleware adds the headers and the admin and public CSP.
- **HTTPS:** `ForceHttps` and HSTS are controlled by Settings → Security. Both can be switched on only over HTTPS.
- **Absolute URLs:** in production they are built from `APP_URL` (`URL::forceRootUrl`).
- **Server-side fetching:** `App\Core\Security\Http\SafeFetcher` (SSRF guard).
- **Logs:** the `RedactLogSecrets` tap on every channel, plus `#[\SensitiveParameter]`.
- **Retention:** daily `activitylog:clean`, `auth:clear-resets`, `queue:prune-failed --hours=720` and `model:prune`.
- **Activity log (task 2.6):** `App\Core\Activity` writes users, roles, entries, terms, media, folders, menus, redirects, permission and role changes, menu saves and settings changes, each with its fields before and after. Only the fields listed in `TrackedModels` are stored, so passwords and bodies never are. The screen (`/admin/activity`, `activity.view`) filters by user, module and period and is read-only.
- **Media folder:** the hourly `ProbeMediaFolder` probe.
- **Health card warnings:** debug, `APP_ENV`, installer lock, HTTPS, media probe and cron.
- **Wrong document root:** a deny-all `.htaccess` in the project root.

Open: the permission matrix has rows only for users, roles, entries and taxonomies. ADR 0010 lists the other routes and their permissions for the owner to add.
