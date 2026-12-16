# goldencg.net: one-off cron commands

Commands for the host of goldencg.net (DirectAdmin, CloudLinux, no SSH). The full update procedure, step by step, is in `goldencg-updating-the-site.md`. The general method is in `11-cpanel-cron-guide.md`, section "One-off commands without a terminal". Add a new section here each time a new command is needed, with a title that says what it does.

Facts used in every command:

| | |
|---|---|
| Account folder | `/home/goldecf` |
| Application | `/home/goldecf/walnut` |
| PHP | `/opt/alt/php83/usr/bin/php` |
| Output | `walnut/storage/logs/oneoff.log` |

## How to run any of them

1. DirectAdmin → **Advanced Features → Cron Jobs → Create**.
2. Set the schedule to every minute: `* * * * *`.
3. Paste the command, save, and wait 1–2 minutes.
4. Open `walnut/storage/logs/oneoff.log` and read the end of it.
5. **Delete the cron job.** Leave only the permanent job (`... artisan schedule:run >> /dev/null 2>&1`).
6. Delete `oneoff.log`.

A one-off job left running repeats every minute, so step 5 is not optional.

## Clear the caches

After uploading new files (an update of the core, the theme or the module), so the site stops using old compiled views and cached pages.

```
cd /home/goldecf/walnut && (/opt/alt/php83/usr/bin/php artisan cache:clear && /opt/alt/php83/usr/bin/php artisan view:clear && /opt/alt/php83/usr/bin/php artisan page-cache:clear) >> storage/logs/oneoff.log 2>&1
```

Success looks like three lines saying the cache, the compiled views and the page cache were cleared.

## Update the core with a patch zip

Build it on the computer with `bash scripts/release/build-patch.sh` (doc 13, section 9, way C). Upload `walnut-patch-<from>-<to>.zip` into `walnut/`, extract it there with "Merge and overwrite", then run the command printed in `walnut-patch-<from>-<to>.txt` (it is made for this host: it removes deleted files, migrates and clears every cache). Afterwards move the tag: `git tag -f live <to> && git push -f origin live`.

## Run the migrations

After an update that adds database changes (check the release notes).

```
cd /home/goldecf/walnut && /opt/alt/php83/usr/bin/php artisan migrate --force >> storage/logs/oneoff.log 2>&1
```

## Update the Golden module and theme

After uploading a new `golden.zip` into `walnut/` (extract it there with "Merge and overwrite").

```
cd /home/goldecf/walnut && (/opt/alt/php83/usr/bin/php artisan migrate --force && /opt/alt/php83/usr/bin/php artisan theme:publish golden && /opt/alt/php83/usr/bin/php artisan cache:clear && /opt/alt/php83/usr/bin/php artisan view:clear && /opt/alt/php83/usr/bin/php artisan page-cache:clear) >> storage/logs/oneoff.log 2>&1
```

The first time only, put `/opt/alt/php83/usr/bin/php artisan module:enable Golden &&` at the start of the list.

## Import Golden content from a zip

For the projects, testimonials, job openings, posts and the Home, About and Cooperation pages, from `golden-content.zip` (made on another site with `php artisan golden:export-content`). Upload the zip, without extracting it, to `walnut/storage/app/` first. Safe to run again: nothing is duplicated.

```
cd /home/goldecf/walnut && (/opt/alt/php83/usr/bin/php artisan golden:import-content storage/app/golden-content.zip && /opt/alt/php83/usr/bin/php artisan cache:clear && /opt/alt/php83/usr/bin/php artisan page-cache:clear) >> storage/logs/oneoff.log 2>&1
```

The log ends with a line like `Created 14, updated 3, skipped 0. Pictures: 11 added, 1 reused.` Afterwards delete the zip from `storage/app/` too. The smaller picture sizes are made by the normal scheduler job within a few minutes.

## Notes

- Never put a password, a key or the contents of `.env` in a command or in this file.
- If a command fails, read the end of `walnut/storage/logs/laravel.log`: the line that starts with a date and contains `production.ERROR` names the cause. Do not post the whole file anywhere public.
