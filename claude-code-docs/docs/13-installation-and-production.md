# 13 Installation on shared hosting (cPanel or DirectAdmin) and going to production

This guide takes Walnut from your development machine to a live site on cPanel or DirectAdmin shared hosting. Follow it in order. The steps name cPanel's screens; section 3.4 lists where each one is in DirectAdmin. Related guides: [11 cron](11-cpanel-cron-guide.md), [12 backups](12-backup-restore.md), [ADR 0009 installer](adr/0009-web-installer.md), [ADR 0010 security](adr/0010-security-hardening.md).

Placeholders: `ACCOUNT` is your panel username, `example.ir` is your domain.

## 1. What you need

| Item | Requirement |
| --- | --- |
| PHP | 8.3 or 8.4 (the versions Walnut is checked on), for the website and for the command line (cron). Prefer the version you build the release with. |
| PHP extensions | ctype, dom, exif, fileinfo, filter, hash, json, libxml, mbstring, openssl, pcre, pdo, pdo_mysql, session, simplexml, tokenizer, zlib, and gd or imagick. Also enable intl (the System screen warns without it). `proc_open`, `exec` and SSH are not needed. |
| Database | MySQL 8.0+ or MariaDB 10.6+ (SQLite is for development only). Hosts often say only "MariaDB 10": check the exact version with `SELECT VERSION();` in phpMyAdmin. |
| Panel features | File Manager, databases, cron jobs, SSL certificates. Terminal (SSH) helps but is optional. |
| Domain | Pointed at the host, with an SSL certificate (free AutoSSL / Let's Encrypt is enough) |

Ask the host before buying if you are not sure about PHP 8.3, MySQL 8 or a once-per-minute cron.

## 2. Build the release zip

The server has no Node.js or Composer, so you upload a ready-made zip. Until releases are published from tags (docs/08 "Releases"), build it on your machine, in WSL, from the project folder:

```bash
git pull                      # build from current main
npm ci
npm run build
bash scripts/release/build-release.sh 0.1.0
```

- The version must match `'version'` in `config/walnut.php`.
- Your local PHP needs the `zip` and `sodium` extensions.
- "warning: RELEASE_SIGNING_KEY is not set" is expected for a local build.
- The result is `dist/walnut-0.1.0.zip`. It contains `vendor/` and the built admin, and never your `.env`, local database or uploads.
- In Windows the file is under `\\wsl.localhost\Ubuntu\home\<you>\...\walnut-core-cms\dist\`. Browsers cannot always upload from a `\\wsl.localhost` path, so copy the zip to the Desktop first.

Never upload your development folder: it holds your local `.env`, `node_modules` and test data.

## 3. Prepare the hosting panel

### 3.1 PHP version and extensions
1. Open **Select PHP Version** (or **MultiPHP Manager**) and choose **8.3** or **8.4** for the domain. Do not take a newer version just because it is the panel's default (for example 8.5): Walnut is not checked on it yet.
2. Under **Extensions**, tick the extensions from section 1.
3. Under **Options** (if offered), set at least:

   | Option | Value |
   | --- | --- |
   | `memory_limit` | 256M |
   | `max_execution_time` | 120 |
   | `upload_max_filesize` and `post_max_size` | 16M or more (large media uploads are sent in 2 MB pieces, so this is enough) |

### 3.2 Database
1. Open **MySQL Databases**.
2. Create a database, for example `ACCOUNT_walnut`.
3. Create a user with a long random password (24+ characters). Leave out `$`, `"`, `'` and `#`: they need quoting in `.env`.
4. **Add User To Database** with **ALL PRIVILEGES**.
5. Write down the database name, user name and password, in a password manager. The host is usually `localhost`, the port `3306`.
6. Check the server version: open **phpMyAdmin** and read **Database server → Server version**, or run `SELECT VERSION();` in its **SQL** tab. MariaDB must be 10.6 or newer (11.x is fine; a suffix such as `-MariaDB-cll-lve` only means CloudLinux), MySQL 8.0 or newer. With 10.3, 10.4 or 10.5 the installer refuses the database: ask the host for a newer server.

### 3.3 SSL certificate
Open **SSL/TLS Status** and run **AutoSSL** for the domain (or install the certificate your host gives you). Check that `https://example.ir` opens without a browser warning before you install. Installing straight on https saves changing the address later.

### 3.4 DirectAdmin
The same steps, under different names:

| cPanel | DirectAdmin |
| --- | --- |
| Select PHP Version | **Extra Features → Select PHP version** (PHP Selector). **Account Global Settings** covers every domain of the account. |
| MySQL Databases | **Account Manager → MySQL Management → Create new database**. The user is created with it and already has all privileges. |
| SSL/TLS Status, AutoSSL | **Account Manager → SSL Certificates → Free & automatic certificate from Let's Encrypt** |
| File Manager | **System Info & Files → File Manager** |
| Cron Jobs | **Advanced Features → Cron Jobs** (see [11](11-cpanel-cron-guide.md#step-by-step-in-directadmin)) |
| Email Accounts | **E-mail Manager → E-mail Accounts** |
| Web folder `/home/ACCOUNT/public_html` | `/home/ACCOUNT/domains/example.ir/public_html` (one per domain) |

Details that differ in DirectAdmin:

- **Database.** Names and users get the account prefix (`ACCOUNT_`), so typing `walnut` gives `ACCOUNT_walnut` for both. Open **Advanced mode** to set the user name and password yourself; in simple mode a generated password is shown **only once**, right after **Create**, so copy it at once. There is no separate "add user to database" step.
- **SSL.** Tick the domain and its `www` form. Leave the wildcard (`*.example.ir`) off unless it works without DNS changes. If the certificate fails, the domain's DNS does not point at this server yet.
- **Home folder.** In File Manager, **My Files** (or the house icon) is `/home/ACCOUNT`. The `public_html` there, shown with a link icon, is DirectAdmin's own link to `domains/example.ir/public_html`: leave it alone.

DirectAdmin hosts often give no SSH. Run Artisan commands as one-off cron jobs ([11, "One-off commands without a terminal"](11-cpanel-cron-guide.md#one-off-commands-without-a-terminal)), and make the domain's `public_html` a symlink to `walnut/public` the same way (section 4.2, option C).

## 4. Upload and set the document root

The web server must serve **only** the `public/` folder. Everything else (`.env`, `storage`, `vendor`) must stay unreachable from the web.

### 4.1 Upload
1. In **File Manager**, go to your home folder `/home/ACCOUNT` (not `public_html`, and not inside `domains`).
2. Create a folder `walnut` and open it. Another name works too; then use it in place of `walnut` in every path of this guide, the cron line and the symlink.
3. Upload the zip into it. If the File Manager refuses the size, upload it over FTP instead.
4. **Extract** it into the **current** folder. If the panel offers to create a sub-folder, refuse: the files must not end up in `walnut/walnut-0.1.0/`.
5. You should now have `/home/ACCOUNT/walnut/artisan` and `/home/ACCOUNT/walnut/public/index.php`, next to `app`, `storage`, `vendor` and the others. Every file shows the date 1 January 2020: the release zip uses a fixed date on purpose, so the same version always gives the same zip.
6. Delete the zip from the server, and empty the panel's trash too (files there still count against the quota).

If you extract into `public_html` by mistake, the site answers *"Walnut CMS: the document root must point to the public folder"*. That is a safety lock: move the files out.

### 4.2 Point the domain at `walnut/public`
Pick the option your host allows.

**A. Addon domain or subdomain (easiest).** In **Domains**, create or **Manage** the domain and set **Document Root** to `walnut/public`.

**B. Main domain, with Terminal.** The main domain's root is usually fixed to `public_html`. Replace that folder with a link to `walnut/public`:

```bash
cd ~
mv public_html public_html.old      # keep the old content; delete later if empty
ln -s /home/ACCOUNT/walnut/public public_html
```

**C. Main domain, without Terminal: a one-off cron job.** A cron job runs shell commands as your own user, so it can make the link of option B. Shared hosts often refuse to change the document root but allow symlinks; this needs no ticket. On DirectAdmin (adjust the paths for cPanel), add an every-minute cron job with this command:

```
P=/home/ACCOUNT/domains/example.ir; [ -L $P/public_html ] || { mv $P/public_html $P/public_html.old && ln -s /home/ACCOUNT/walnut/public $P/public_html; } >> /home/ACCOUNT/walnut/storage/logs/oneoff.log 2>&1
```

It keeps the old folder as `public_html.old` and does nothing once the link exists. After a minute or two, `public_html` shows as a link (`L` in the permissions; its size is the length of the target path) and the site opens `/install`. Then delete the cron job. If the domain folder also has a `private_html` that is a real folder (some DirectAdmin servers serve https from it), link it the same way to `./public_html`. If the site then answers 403 or 500, the server does not follow links: undo with `P=/home/ACCOUNT/domains/example.ir; [ -L $P/public_html ] && rm $P/public_html && mv $P/public_html.old $P/public_html` as another one-off cron job, and use option D.

**D. Ask the host's support:** "Please set the document root of example.ir to /home/ACCOUNT/walnut/public, or make public_html a symlink to it." On DirectAdmin the folder is `/home/ACCOUNT/domains/example.ir/public_html`. A ready message in Persian:

> سلام، لطفاً پوشهٔ `/home/ACCOUNT/domains/example.ir/public_html` را با یک symlink به `/home/ACCOUNT/walnut/public` جایگزین کنید (Document Root دامنهٔ example.ir باید پوشهٔ `walnut/public` باشد). محتوای فعلی public_html لازم نیست. با تشکر

**Check the result** by opening `https://example.ir` (in a private window, so no old page is cached):

| You see | Meaning |
| --- | --- |
| A redirect to `/install` | Correct. Go on to section 5. |
| *"the document root must point to the public folder"* | The link points at `walnut` instead of `walnut/public`. Ask for the target to be fixed. |
| The host's default page | The link is not in place yet. |

Do not try to move the contents of `public/` into `public_html`: Walnut does not support that layout yet (its paths to `vendor/` and the media folder would break).

### 4.3 Folder permissions
Folders `755`, files `644`. These must be writable by PHP (the installer checks them): `storage/` (all of it), `bootstrap/cache`, `public/media`, `public/themes`, and the `walnut` folder itself, so the installer can create `.env`. Never use `777`.

A site's own modules and themes go in `extensions/modules/` and `extensions/themes/` inside the application folder (ADR 0018). When you update the core, keep that folder as it is.

## 5. Run the web installer

Open `https://example.ir`. Every page redirects to `/install`.

1. **Setup token.** In File Manager open `walnut/storage/app/install-token.txt` and paste its code. This proves you control the server.
2. **Requirements.** Fix anything red (PHP extensions in **Select PHP Version**, permissions in File Manager) and click **Check again**.
3. **Database.** Enter the details from step 3.2. The connection is tested before you go on.
4. **Site and admin.** Site name, site address (`https://example.ir`; it must use the domain you opened the installer with) and the first Super Admin. The password needs 12+ characters; keep it in a password manager.

Installing takes up to a minute; do not close the page. The installer then:
- writes `.env` (production, debug off, a new `APP_KEY`, warning-level logs) with mode 0640;
- checks that `.env`, the log and `composer.json` cannot be downloaded, and refuses to finish if they can;
- creates the tables, roles, your admin account and the theme files;
- locks itself: `/install` now answers 404.

If it stops, the message names the step and the details are in `walnut/storage/logs/laravel.log`: open it with **Edit** in File Manager and read the **last** entry that starts with `production.ERROR: Installer step failed:`. Its first line says what went wrong; the `#0 #1 ...` lines below show where. Do not post the log publicly (it holds server paths). Fix the cause and run it again; finished steps are safe to repeat. Section 10 lists known causes.

If it says it *could not request the site's own address*, the server cannot reach its own domain (DNS not pointing at this server yet, or the host blocks it). Ask the host to allow it.

## 6. Right after installing

Do these in the same session.

1. **Sign in** at `https://example.ir/admin` and set up two-factor authentication (required for Super Admin and Admin). Store the recovery codes outside your phone.
2. **Cron job** (scheduled posts, image sizes, sitemap, backups and emails depend on it). In **Cron Jobs**, add a job with all five time fields set to `*` (every minute) and **Run on @reboot** off. The command has the form:

   ```
   <PHP path> /home/<ACCOUNT>/walnut/artisan schedule:run >> /dev/null 2>&1
   ```

   Do not paste it as it is: replace both parts in angle brackets.

   | Part | Replace with |
   | --- | --- |
   | `<PHP path>` | The full path of PHP 8.3 or 8.4 on your host: `/opt/alt/php83/usr/bin/php` with CloudLinux's PHP Selector (common on DirectAdmin; the PHP Selector's `include_path` starts with `/opt/alt/`), `/opt/cpanel/ea-php83/root/usr/bin/php` on cPanel without CloudLinux. Plain `php` or `/usr/local/bin/php` may be another version. More in [11](11-cpanel-cron-guide.md#find-the-php-command). |
   | `<ACCOUNT>` | Your panel username, as in the File Manager path `/home/<ACCOUNT>`. |

   For example, on a CloudLinux host with the username `myuser`:

   ```
   /opt/alt/php83/usr/bin/php /home/myuser/walnut/artisan schedule:run >> /dev/null 2>&1
   ```

   Keep the command on one line, without an empty line after it. This job stays for good (unlike the one-off jobs in this guide). Two minutes later the dashboard's **Site health** card shows the scheduler in green; if not, see [11, "Troubleshooting"](11-cpanel-cron-guide.md#troubleshooting).
3. **Save the secrets off the server.** Open `walnut/.env` in File Manager and copy `APP_KEY` into your password manager. Without it, a restored backup cannot read 2FA secrets or encrypted settings.
4. **Backups.** In `.env` set:

   ```
   BACKUP_ARCHIVE_PASSWORD=<random, at least 16 characters>
   ```

   Save this password with `APP_KEY`. Then in the admin, **Backups → Back up now** and check that a file appears. Plan an off-site copy and a restore test: [12-backup-restore.md](12-backup-restore.md).
5. **Email.** The installer leaves mail on `log`, so password-reset, login-warning and 2FA emails are only written to the log. Create a mailbox in **Email Accounts** (for example `no-reply@example.ir`) and set in `.env`:

   ```
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtps
   MAIL_HOST=mail.example.ir
   MAIL_PORT=465
   MAIL_USERNAME=no-reply@example.ir
   MAIL_PASSWORD=<mailbox password>
   MAIL_FROM_ADDRESS=no-reply@example.ir
   ```

   Your host's **Connect Devices** page shows the exact host and port. Avoid `${` in passwords.
6. **HTTPS.** Sign in over `https://`, open **Settings → Security** and turn on **Force HTTPS**. Turn on **HSTS** only after HTTPS has worked for a few weeks: browsers then refuse plain http for a year, even if the certificate lapses.
7. **CDN (only if you use one, such as ArvanCloud).** Put the CDN's published IP ranges in `TRUSTED_PROXIES` (comma-separated), so rate limits and logs see real visitor IPs. Never use `*`. Leave it empty without a CDN.
8. **Site settings.** In the admin: site name, logo, favicon, contact details, menus, front page (**Settings → Reading**), and **Settings → Search engines**.
9. **Check health.** Open **System** (and the dashboard's **Site health**). Nothing should be red. Wait two minutes after adding the cron line for the scheduler line to turn green.

Edits to `.env` apply on the next request; Walnut does not cache its configuration on shared hosting. After any edit, check that the site still opens.

## 7. Add the site's own theme and module

Skip this section for a site that uses only the core. A client site's theme and module live in their own repository (ADR 0018) and are never in the core's release zip: its `extensions/` folder ships empty. Below, `<Module>` is the module folder (for example `Acme`) and `<theme>` the theme folder (for example `acme`).

1. **Build the theme on your machine.** The server has no Node.js, so the theme's CSS and JS are compiled before upload. In the site's repository run its build (usually `npm run build`) and commit the built `assets/`. Raise `version` in `theme.json` whenever the assets change, or browsers keep the old files.
2. **Make the zip from what is committed**, so no `node_modules` or local files go up:

   ```bash
   git status                     # must be clean
   git archive --format=zip -o ~/site-extensions.zip HEAD extensions/
   ```

   The zip holds `extensions/modules/<Module>` and `extensions/themes/<theme>` as real files. Never zip a core folder where they are linked in for development.
3. **Upload** the zip into `/home/ACCOUNT/walnut` and **Extract** it there. Check that `walnut/extensions/modules/<Module>/module.json` and `walnut/extensions/themes/<theme>/theme.json` exist.
4. **Enable the module, run its migrations and publish the theme**, after the installer has finished (a module's migrations may need the first admin account, for example to add default pictures to the media library). With Terminal:

   ```bash
   cd ~/walnut
   php artisan module:enable <Module>
   php artisan migrate --force
   php artisan theme:publish <theme>
   php artisan cache:clear
   php artisan page-cache:clear
   ```

   Without Terminal, run the same commands as a one-off cron job ([11, "One-off commands without a terminal"](11-cpanel-cron-guide.md#one-off-commands-without-a-terminal)), read the log, then **delete** the cron job.
5. **Choose the theme** in the admin's theme screen and fill in its settings. Pictures a module adds to the media library get their smaller sizes from the queue, so the cron job (section 6) must already run.

To update them later, repeat steps 1 to 3 (extracting over the old files), then run `migrate --force`, `theme:publish <theme>`, `cache:clear` and `page-cache:clear`. `module:enable` is needed only once.

## 8. Production checklist

Tick every line before announcing the site.

| Check | How to verify |
| --- | --- |
| Document root is `walnut/public` | `https://example.ir/.env` and `https://example.ir/composer.json` give 404, not a download |
| `APP_ENV=production`, `APP_DEBUG=false` | System screen: no debug or environment warning |
| `APP_URL` starts with `https://` | System screen: no HTTPS warning |
| Installer locked | `https://example.ir/install` gives 404 |
| Cron runs every minute | Scheduler line green on the System screen |
| `APP_KEY` and `BACKUP_ARCHIVE_PASSWORD` saved off the server | In your password manager |
| A backup exists and was downloaded once | Backups page |
| Mail works | Create a test user with your own second address, have it set up 2FA, then turn its 2FA off from **Users**: an email arrives. Delete the test user afterwards. |
| Force HTTPS on | `http://example.ir` redirects to `https://` |
| 2FA set up for every Super Admin and Admin | Users list, two-factor column |
| At least two Super Admin accounts | So one locked-out owner can be helped |
| Permissions 644 / 755, `.env` 640 | File Manager, **Permissions** column; nothing is 777 |
| Media cannot run code | System screen: no media probe warning (appears after the cron has run) |
| No test content or test users | Pages, Posts, Users |
| Search engines can see the site | **Settings → Search engines**: robots.txt does not block everything; `https://example.ir/sitemap.xml` opens |

## 9. Updating to a new version

The in-app updater is not built yet (task 3.9). Until then:

1. **Backups → Back up now**, then download the file.
2. Turn on **Settings → Maintenance mode**.
3. Build the new zip (section 2), upload it into `walnut/` and extract it over the old files. This keeps `.env`, `storage/`, `public/media` and the site's own `extensions/`, which are not in the zip.
4. Run the update commands. With **Terminal**:

   ```bash
   cd ~/walnut
   php artisan migrate --force
   php artisan optimize:clear
   php artisan page-cache:clear
   ```

   Without Terminal, run them as a one-off cron job ([11, "One-off commands without a terminal"](11-cpanel-cron-guide.md#one-off-commands-without-a-terminal)), then **delete** that cron job.
5. Turn maintenance mode off and check the System screen.

After restoring or importing a database, also run `php artisan walnut:search-index`.

## 10. Troubleshooting

| Problem | Fix |
| --- | --- |
| "the document root must point to the public folder" | The domain points at `walnut/` or the files are in `public_html`. Redo section 4.2. |
| 500 error, blank page | Read `walnut/storage/logs/laravel.log`. Usually a missing PHP extension or a folder that is not writable. |
| Pictures do not show; opening one gives "Internal Server Error", and the host's error log (DirectAdmin: Site summary & logs → Error log) says `media/.htaccess: Option ExecCGI not allowed here` | Fixed in the core after 0.1.0. On an older install, edit `walnut/public/media/.htaccess` and change the line `Options -ExecCGI -Indexes` to `Options -Indexes`, and update `app/Core/Media/Actions/ProtectMediaFolder.php` so the next upload does not write the old line back. |
| Installer: requirement red | **Select PHP Version → Extensions**, or fix permissions (section 4.3), then **Check again**. |
| Installer: database user or password wrong | Re-check in **MySQL Databases** that the user was added to the database with all privileges. "Access denied" is the user or password; "can't connect" or "connection refused" is the host or port. With host `localhost` the port is not used (PHP connects through a local socket); to see it anyway, run `SHOW VARIABLES LIKE 'port';` in phpMyAdmin. |
| Installer stops at "saving the site name" and `laravel.log` says `database.sqlite ... does not exist` | A bug in releases built before 15 December 2026 (commit `3203670`): settings kept the SQLite connection the installer starts with. Build the zip from current `main`, or upload only the fixed `app/Core/Settings/SettingsManager.php` over the old one. Then open `/install` again; finished steps are safe to repeat. |
| `laravel.log` repeats "Could not read enabled modules; no modules were loaded" | Only in releases made before the fix: harmless before install (no database yet), it stops once the installer has run. Newer releases do not log it until the site is installed. If it appears on an installed site, the database cannot be read: check the `.env` database lines. |
| Admin login loops back to the login page | `APP_URL` must be exactly the address in the browser (https, with or without `www`, as you use it). |
| Images upload but stay without smaller sizes | The cron job is not running. |
| Changes do not show on the site | **System → Clear cache**. |
| HTTP 508 under load | The host's process limit (entry processes). Keep the page cache on (default in production) or move to a bigger plan or a VPS (docs/08). |

## Moving to a VPS later

Walnut moves by configuration only: Redis for cache, queue and sessions, Supervisor or Horizon for the queue, Nginx with the media rules from docs/08. See docs/08 "Deployment targets" and "Production configuration checklist".
