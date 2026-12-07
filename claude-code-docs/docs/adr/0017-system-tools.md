# 0017 System tools

Status: accepted (task 3.10)

## Context
Owners on shared hosting have no terminal. They need to see why something is not working (PHP, cron, disk, security settings), clear caches after a change, and read the error log.

## Decision
- A "System" screen backed by `GET /system`, `POST /system/cache` and `GET /system/logs`, with three permissions: `system.view` and `system.cache` (Admin by default), `system.logs` (Super Admin only).
- The service and security checks are the dashboard's `HealthWidget`, so the card and the screen cannot disagree. The screen adds PHP version, extensions, free disk space and writable folders.
- **Clear cache is selective:** the guest page cache, rendered entry content (by changing a generation value that is part of every fingerprint) and compiled views. It does not flush the application cache, which holds sign-in rate limits and cooldowns; a button must not reset them.
- **The log viewer** needs a recent password confirmation. It reads only `*.log` files directly in `storage/logs` (symbolic links elsewhere are ignored), returns at most the last 512 KB and 500 lines, and redacts every line again. The log redaction now also covers password hashes, application keys and encrypted values, which can appear in query errors.
- No download or deletion of logs from the admin.

## Consequences
- Redaction is a safety net, not a guarantee; this is why the logs have their own permission.
- Hosts that send logs to syslog or stderr show an empty viewer.
