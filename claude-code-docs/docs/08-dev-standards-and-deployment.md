# 08 Development standards and deployment

One Git repository, trunk-based development with short-lived branches, and CI that produces a ready-to-upload release zip so cPanel users never need Node.js or Composer on the server.

## Code quality
| Area | Standard |
| --- | --- |
| PHP style | Laravel Pint (PSR-12 preset) |
| PHP static analysis | Larastan level 6 at start, raise to 8 |
| PHP tests | Pest: feature test per API endpoint (happy path, validation, permission denied), unit tests for actions |
| TypeScript and React | ESLint + Prettier, TypeScript strict, no `any` without a comment |
| Frontend tests | Vitest + Testing Library for components; Playwright for 10 to 15 critical flows (login, create and publish page, upload media, build menu, edit SEO) |
| Coverage goal | 80% or more on Actions and API; critical flows covered end to end |
| Commits and PRs | Conventional Commits; PR template with screenshots for UI; one reviewer required |
| Docs | ADRs in `docs/adr/` for every major decision; OpenAPI auto-generated; developer guide for modules and themes |

## CI pipeline
1. Install dependencies (cached, from lock files only: `composer install`, `npm ci`), run Pint, Larastan, ESLint, `tsc`; generate TypeScript types and fail if changed.
2. Security gates: `composer audit`, `npm audit --audit-level=high`, secret scan (gitleaks), licence check (permissive only), and the forbidden-pattern greps from `07-seo-performance-security.md`. Any failure blocks the merge.
3. Pest (with a MySQL service), including the route-walking permission-matrix test; Vitest; Playwright against a seeded app.
4. Build admin and default theme assets with Vite; check the bundle-size budget.
5. `composer install --no-dev --optimize-autoloader`; package a release zip (vendor and `public/build` included; no `.env`, tests, `node_modules`, `.git` or dev tools such as Telescope or Debugbar).
6. On tag: sign the release zip with the project's Ed25519 private key (held only in CI secrets, never in the repository), publish the zip, its SHA-256 checksum and signature; changelog generated from commits.

## Environments
Local (Laravel Sail or Herd), staging (a VPS that mirrors a typical cPanel setup: same PHP version, no Redis, database queue), production.

## Deployment targets
| Target | How |
| --- | --- |
| cPanel shared hosting | Upload the release zip or use the web installer; document root points to `public/`; cron `* * * * * php artisan schedule:run`; the scheduler runs `queue:work --stop-when-empty --max-time=50` every minute (setup guide: `11-cpanel-cron-guide.md`); updates through the in-app updater |
| VPS | Scripted provisioning (Nginx, PHP-FPM, MySQL, Redis, Supervisor); zero-downtime deploys (Deployer); Redis for cache, queue and sessions (and `PAGE_CACHE_STORE=redis`); Horizon |

Site search (task 3.5, ADR 0014) is indexed by the queue worker. After restoring or importing a database, run `php artisan walnut:search-index`.

Every deploy or theme change ends with `php artisan page-cache:clear` (guest page cache, docs/07).

**Web installer (ADR 0009):** after uploading, open the site; it redirects to `/install`. Copy the setup token from `storage/app/install-token.txt` (cPanel File Manager), then follow the steps. Afterwards `/install` answers 404. A site set up by hand (development, SSH) runs `php artisan installer:lock` once instead; `composer setup` already does.

## Releases (task 2.2)
`.github/workflows/release.yml` runs on every tag `vX.Y.Z` (and by hand as a dry run that publishes nothing). It runs `npm run build`, then `scripts/release/build-release.sh <version>`, which:
- exports the files tracked by git at the tag (`git archive`, so no `.env`, `node_modules` or local files), removes tests, dev tooling, docs, front-end sources and the demo seeders, runs `composer install --no-dev --optimize-autoloader`, and adds `public/build`;
- refuses to build if `config/walnut.php` does not say the tag's version, if `public/hot` exists, or if a dev package, `.env`, a lock/token file or any file in `storage` is in the package;
- writes `walnut-<version>.zip` (sorted entries, fixed dates and permissions, so the same input gives the same bytes), `.zip.sha256` and `.zip.sig`.

The signature is Ed25519 (libsodium), detached, over the zip's bytes, as base64. One-time setup: `php scripts/release/sign.php keygen`, keep the secret as the repository secret `RELEASE_SIGNING_KEY` (never in the repository), and ship the public key in the app for the updater (task 3.9). Check a download with `sha256sum -c walnut-X.zip.sha256` and `php scripts/release/sign.php verify walnut-X.zip walnut-X.zip.sig <public key>`. A tag build fails without the secret. The GitHub release lists the commit subjects since the previous tag; tags with a suffix (`1.0.0-rc.1`) are marked pre-release.

Bump `version` in `config/walnut.php` in the commit that gets tagged.

## Compatibility matrix tested in CI
PHP 8.3 and 8.4; MySQL 8 and MariaDB 10.6 / 10.11; GD and Imagick image drivers.

## Production configuration checklist
- `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY` (backed up separately from the site), `APP_URL` with `https://`.
- `SESSION_SECURE_COOKIE=true` once HTTPS works; `SESSION_LIFETIME=60`.
- `TRUSTED_PROXIES` set only to the CDN/proxy ranges actually in front of the site (empty when there is none).
- Document root is `public/`; when a cPanel host forces `public_html`, use the split layout (app above `public_html`, only `public/` contents inside). The installer verifies `.env`, logs and `composer.json` are not web-readable.
- File permissions 0644 / 0755, `.env` 0640 or stricter; never 0777.
- `BACKUP_ARCHIVE_PASSWORD` set; backups go to a non-public disk and an off-site (domestic) copy. See 12-backup-restore.md.
- Once the site opens over https://, sign in to the admin over https:// and turn on Settings → Security → Force HTTPS. Turn on HSTS after HTTPS has run without trouble for a while: browsers then refuse plain HTTP for a year (ADR 0010).
- The system health screen shows no red warnings (dashboard "Site health": debug, `APP_ENV`, installer lock, HTTPS, media probe, cron).
- **Nginx (VPS)** ignores `.htaccess`. Give the media folder the same protection in the server block:

  ```nginx
  location ^~ /media/ {
      add_header X-Content-Type-Options nosniff always;
      location ~* \.(php\d*|pht|phtml|phar|phps|shtml?|cgi|pl|py|sh|exe|html?|xhtml|js|svgz?)(\.|$) { deny all; }
      location ~ /\. { deny all; }
  }
  ```

## Shared-hosting facts to design around
- Typical CloudLinux limit: about 20 concurrent PHP requests (entry processes); above that visitors get HTTP 508.
- About 1 GB RAM and about one CPU core per account; no persistent queue workers, so run the queue from cron.
- Full-page caching for guests is what keeps a small account alive under Googlebot and traffic spikes.
- Other customers share the same server: keep secrets out of world-readable files and never rely on `/tmp` for anything sensitive.
- Many Iranian sites sit behind a domestic CDN (such as ArvanCloud): configure trusted proxies so rate limits and logs see the real visitor IP.
- PHP-FPM hosts ignore `php_flag` in `.htaccess`; upload-folder protection must use `RemoveHandler`, `<FilesMatch>` deny rules and the probe-file check, not `php_flag engine off` alone.
