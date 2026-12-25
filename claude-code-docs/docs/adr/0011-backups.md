# 0011 Backups: our own implementation

## Context
Task 2.7 named spatie/laravel-backup. It does not fit this project:
- 9.x supports Laravel 12 at most. 10.x needs PHP 8.4, but the baseline here is PHP 8.3.
- It shells out to `mysqldump`, which cheap shared hosting often does not allow or install.
- Its zips are encrypted with a password from config, but it adds a lot of surface (notifications, monitoring, cleanup strategies) that v1 does not need.

The owner chose to build it ourselves, with no new dependency.

## Decision
- **Code:** `app/Core/Backups`. Actions: `DumpDatabase`, `BuildBackupArchive`, `CopyBackupOffsite`, `PruneBackups`, `ListBackups`, `CreateBackup`.
- **Database dump:** pure PHP over PDO, no `mysqldump`. MySQL/MariaDB is read inside `START TRANSACTION WITH CONSISTENT SNAPSHOT`, so the dump is consistent. Tables are written as `DROP TABLE IF EXISTS` + `CREATE TABLE` + chunked multi-row `INSERT`s. Table names are checked against `^[A-Za-z0-9_$]+$`. Cache, sessions and queue tables are structure only. SQLite (development) uses `VACUUM INTO`.
- **Archive:** `ZipArchive` with AES-256. Password from `BACKUP_ARCHIVE_PASSWORD` (at least 16 characters), never stored in the archive. Contents: `database.sql` (or `database.sqlite`), `media/` and `manifest.json`. The archive is read back with the password before it counts as done. File names inside a zip are not encrypted; only their content is.
- **Storage:** the private `backups` disk (`storage/app/private/backups`). Optional off-site copy to the disk named in `BACKUP_OFFSITE_DISK` (any S3-compatible disk). On both, the first backup of each of the last `BACKUP_KEEP` (14) days is kept, and the three newest others; so backups started by hand cannot push the daily ones out.
- **Running:** a queued job (`RunBackupJob`) from the scheduler at `BACKUP_AT` (UTC, default 00:30), from the admin ("Back up now"), or `php artisan walnut:backup`. A cache lock stops two at once. The result goes to the health widget and the activity log.
- **Download:** the admin asks for a link behind password confirmation (`password.confirm`, 423 when stale). The link is a 2-minute signed URL bound to that user. The download itself is logged. Only Super Admin has `backups.download`; Admin gets `backups.view` and `backups.create`.
- **Not in the backup:** `.env` and `APP_KEY`. Without `APP_KEY`, encrypted values (2FA secrets, encrypted settings) cannot be read after a restore. Keep it, and the archive password, somewhere safe and outside the site.

## Consequences
- No new dependency, works on PHP 8.3 and on hosts without `mysqldump`.
- A PHP dump is slower than `mysqldump` and holds a snapshot open for the run. Fine for the site sizes v1 targets; revisit for very large databases.
- The MySQL/MariaDB dump path has only been run against SQLite so far. The owner's restore test (task 2.7) is what proves it.
- On existing installs the Admin role does not get the new permissions automatically (only Super Admin does). Grant `backups.view` and `backups.create` by hand.
- A backup on the same server is not a real backup. The docs and the admin page say to set an off-site disk.
- Zip download relies on the Sanctum SPA cookie being sent on a top-level navigation to the signed URL (same site, so it is).
