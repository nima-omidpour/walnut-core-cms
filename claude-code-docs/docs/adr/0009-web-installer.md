# 0009 Web installer

## Context
Shared-hosting owners install from a release zip without SSH (docs/08). A fresh upload has no `.env`: no `APP_KEY`, no database, and `APP_URL` falls back to `localhost`. With those defaults the app cannot run: encrypted cookies need a key, sessions and cache use the database driver, and the trusted-hosts check rejects the real domain. docs/07 sets the security rules (setup token, `.env` 0640, self-test, lock). Task 2.1 builds the installer.

## Decision
- **Blade, not the React admin.** The installer is a server-rendered, four-step wizard (`resources/views/installer`) with plain forms, inline CSS (RTL, light and dark) and no JavaScript. The admin SPA needs Sanctum and a database session, which do not exist yet.
- **State lives in `storage/app`** (`Installation`): `installed.lock` (the site is installed; all installer routes answer 404), `install-token.txt` (the one-time setup token, made on the first visit to `/install`, read by the owner in cPanel File Manager) and `install.key` (the new `APP_KEY`). Token and key are made with exclusive file creation, mode 0600, and deleted when the installer locks itself.
- **Pre-install runtime settings.** `InstallerServiceProvider` is registered first. For web requests while the site is not installed it sets `app.key` to the install key, `app.url` to the address the browser used, an encrypted file session with its own cookie name (`walnut_install`), file cache, sync queue and the Persian locale. Console commands never get these settings. If storage cannot be written the installer only shows what to fix.
- **Everything else waits.** The global `RedirectToInstaller` middleware sends every page to `/install` and answers 503 (`code: not_installed`) on the API until the lock file exists.
- **Steps:** token → requirements (PHP 8.3+, runtime extensions from `composer.lock`, GD or Imagick, writable folders, `.env.example` present) → database (throwaway connection, MySQL 8.0+ / MariaDB 10.6+) → site name, address and first Super Admin. The address must use the host the installer was opened with, so trusted hosts cannot lock the owner out. The database details stay in the encrypted session between steps; the admin password is never stored.
- **`InstallSite` order:** check again → write `.env` from `.env.example` (production, debug off, the install key; temp file, renamed, mode 0640; parsed again to make sure every value reads back) → self-test → migrate and seed → site name → Super Admin (the only way one is created, ADR 0003) → media `.htaccess` → theme assets → `config:clear` → lock. If the self-test finds `/.env`, `/storage/logs/laravel.log` or `/composer.json` downloadable, or cannot reach the site at all, the previous `.env` is restored and the installer refuses to finish. Every later step can run again, so a failed install is retried rather than repaired by hand.
- **Self-test detection:** a file counts as served only when the response contains something only that file holds (the new key, a marker just written to the log, `"laravel/framework"`). PHP's built-in server is skipped: it always serves `public/`, and it handles one request at a time, so it cannot answer a request made from inside one of its own requests.
- **Manual installs:** `php artisan installer:lock` writes the lock file. `composer setup` runs it, so development installs do not hit the installer.

## Consequences
- Existing development databases need `php artisan installer:lock` once; until then every page redirects to `/install`.
- Hosts where the server cannot request its own domain (no hairpin routing) cannot finish the installer. A pilot (task 2.10) will show whether this happens on Iranian hosts.
- Mail is left on the `log` mailer; sending is set up later.
- The health screen's "installer unlocked" warning belongs to task 2.5.
