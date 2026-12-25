# Backups and restore

See ADR 0011 for the design.

## Set up
1. In `.env` set `BACKUP_ARCHIVE_PASSWORD` to a random string of at least 16 characters. Store it in a password manager, **not only on the server**.
2. Make sure the scheduler runs (see `11-cpanel-cron-guide.md`). A backup is made every night at `BACKUP_AT` (UTC, default `00:30`).
3. Off-site copy (strongly recommended): add an S3-compatible disk to `config/filesystems.php` (a domestic provider), then set `BACKUP_OFFSITE_DISK=<disk name>`. `BACKUP_KEEP` (default 14) is for how many days the daily backup is kept; the three newest others (made by hand) are kept too.
4. Keep a copy of `APP_KEY` outside the server. It is **not** in the backup.

Manual backup: the **Backups** page in the admin, or `php artisan walnut:backup`.

## What is inside
| Entry | Content |
|---|---|
| `database.sql` | MySQL/MariaDB dump (`database.sqlite` on SQLite). Cache, sessions and queue tables are empty. |
| `media/` | Everything under the media disk |
| `form-attachments/` | Files visitors sent through forms (present when there are any) |
| `manifest.json` | Time, app version, database driver, file counts |

The zip is AES-256 encrypted. Use 7-Zip, Keka or `7z x`. macOS Archive Utility and old Windows Explorer cannot open AES zips.

## Restore
1. Download the backup (Backups page, password confirmation required) or fetch it from the off-site disk.
2. Extract it with the password from `BACKUP_ARCHIVE_PASSWORD`: `7z x walnut-YYYYMMDD-HHMMSS-xxxxxxxx.zip`.
3. On the new or repaired server, install the same Walnut version (the release zip) and put your saved `.env` in place. It **must contain the original `APP_KEY`**, the database credentials and `BACKUP_ARCHIVE_PASSWORD`.
4. Empty database, then import the dump: `mysql -u USER -p DBNAME < database.sql` or phpMyAdmin's Import. (SQLite: replace `database/database.sqlite` with `database.sqlite`.)
5. Copy the extracted `media/` folder into the media disk root (default `storage/app/public/media`, or what `config/filesystems.php` says).
6. If there is a `form-attachments/` folder, copy it into `storage/app/private/` (never under `public/`).
7. Run `php artisan migrate --force` (applies migrations newer than the backup), then `php artisan optimize:clear` and `php artisan storage:link` if the link is missing.
8. Log in, open a page and a media item, and check the health widget.

If `APP_KEY` is lost: the site and content come back, but 2FA secrets and encrypted settings cannot be read. Users must set up 2FA again, and encrypted settings must be re-entered.

## Owner check (task 2.7)
Before a release, restore the latest backup into a throw-away database and confirm that pages, menus, users and media come back. This is manual for now.
