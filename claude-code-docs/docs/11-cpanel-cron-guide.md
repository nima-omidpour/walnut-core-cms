# 11 Cron and queue setup (cPanel and DirectAdmin)

Shared hosting cannot keep a background process running, so Walnut uses one cron line. Every minute it runs the scheduler, and the scheduler starts a short queue worker. Without this line, scheduled posts are not published and image sizes, sitemaps, cache purges and emails wait for ever. The dashboard's "Site health" card shows a warning until the line works.

## What runs every minute
`php artisan schedule:run` does the following (see `routes/console.php`):
1. Writes the scheduler heartbeat the health card reads.
2. Publishes scheduled posts whose time has come.
3. Starts due tasks: pruning old data (hourly and daily) and the daily sitemap build.
4. Last: `queue:work --stop-when-empty --max-time=50 --tries=3 --memory=128`. It processes waiting jobs, then stops when the queue is empty or after 50 seconds, so workers never pile up. It only runs when `QUEUE_CONNECTION=database` (the default); on a VPS with Redis, Supervisor or Horizon runs the workers instead.

Every task runs inside the scheduler's own PHP process, so hosts that disable `proc_open` (common on shared hosting) work with the same single line. New scheduled commands must follow this too (see the note in `routes/console.php`).

## Find the PHP command
The cron line needs the full path of a PHP 8.3 or 8.4 binary. The command-line PHP can be a different version from the website's, so do not rely on plain `php`.

| Panel | Usual path for PHP 8.3 |
| --- | --- |
| cPanel (EasyApache) | `/opt/cpanel/ea-php83/root/usr/bin/php` (or `/usr/local/bin/php` if that is 8.3) |
| CloudLinux PHP Selector (cPanel or DirectAdmin) | `/opt/alt/php83/usr/bin/php` |
| DirectAdmin without CloudLinux | `/usr/local/php83/bin/php` (or `/usr/local/bin/php` if that is 8.3) |

The host runs CloudLinux when the **PHP Selector** page's `include_path` option starts with `/opt/alt/php…`. Ask your host if you are not sure.

## Find the app folder
It is the folder that contains the `artisan` file, for example `/home/ACCOUNT/walnut` (app outside the web folder). The File Manager shows the path at the top.

## Step by step in cPanel
1. Open **Cron Jobs** (under Advanced).
2. Under **Add New Cron Job**, set **Common Settings** to **Once Per Minute (\* \* \* \* \*)**. All five time fields must be `*`.
3. In **Command**, enter (replace the two paths):

   ```
   /opt/cpanel/ea-php83/root/usr/bin/php /home/ACCOUNT/walnut/artisan schedule:run >> /dev/null 2>&1
   ```

4. Click **Add New Cron Job**.
5. Wait two minutes, then reload the admin dashboard. **Scheduler last ran** in the Site health card should show the current time with a green dot.

## Step by step in DirectAdmin
1. Open **Advanced Features → Cron Jobs** and click **Create cron job**.
2. Set **Minute**, **Hour**, **Day of Month**, **Month** and **Day of Week** all to `*`.
3. In **Command**, enter (replace the two paths):

   ```
   /opt/alt/php83/usr/bin/php /home/ACCOUNT/walnut/artisan schedule:run >> /dev/null 2>&1
   ```

4. Save, wait two minutes and check the Site health card as above.

To keep a log for troubleshooting on either panel, write to a file instead of `/dev/null`: `>> /home/ACCOUNT/walnut/storage/logs/cron.log 2>&1` (and delete the file when you are done; it grows every minute).

## One-off commands without a terminal
Without SSH (common on DirectAdmin hosts), run an Artisan command once by adding a temporary every-minute cron job, then deleting it after it has run. Join several commands with `&&` and keep the output in a log:

```
cd /home/ACCOUNT/walnut && (/opt/alt/php83/usr/bin/php artisan migrate --force && /opt/alt/php83/usr/bin/php artisan optimize:clear) >> storage/logs/oneoff.log 2>&1
```

A ready list of these commands for the goldencg.net host (clearing caches, migrating, updating Golden, importing content) is in [goldencg-oneoff-commands.md](goldencg-oneoff-commands.md); copy its layout for another site.

Wait one or two minutes, read `storage/logs/oneoff.log` in the File Manager, then **delete the cron job**: left in place, it runs again every minute. Delete the log file too.

## Check that it works
- The Site health card says "Scheduler last ran" with a time less than two minutes old. It turns to a warning after five minutes without a run.
- Schedule a post for two minutes from now. It should be published within a minute of that time.
- Upload a large image: its smaller sizes appear within about a minute.

## Troubleshooting
| Problem | What to check |
| --- | --- |
| Health card still warns after five minutes | The paths in the command. Log to a file (see above) and read the error, or run the same command in the panel's **Terminal** if your host has one. |
| "Could not open input file: artisan" | The path to `artisan` is wrong. Use the full path from the File Manager. |
| A PHP version or extension error | The cron PHP is older than 8.3 or lacks an extension. Use a versioned path from "Find the PHP command". On CloudLinux the extensions ticked in the PHP Selector apply to `/opt/alt/php83` as well. |
| Your host does not allow every minute | Some hosts allow only every 5 or 15 minutes. Use the shortest interval offered (for example `*/5 * * * *`). Scheduled posts then go live up to that many minutes late, and the health card's five-minute limit must not be exceeded, so every 5 minutes is the longest that stays green. |
| "Many background jobs are waiting" | The queue is longer than one minute's work. Wait a few minutes; if it stays, check `storage/logs/laravel.log`. |
| "Background jobs failed" | A job failed three times. The reason is in `storage/logs/laravel.log`. After fixing it, run `php artisan queue:retry all` (as a one-off command without a terminal). |
| Cron emails arrive every minute | Add `>> /dev/null 2>&1` to the command, or clear the cron email address on the Cron Jobs page. |
| The host's CPU limit is reached | Each run is short when nothing is waiting. If your plan is very small, use every 5 minutes. |

## Notes
- Do not add a second cron line for `queue:work`. The scheduler already starts it, and two workers only compete for the same jobs.
- After moving the site to another folder or server, or changing the PHP version, update the paths in the cron line.
- Never use a URL-based cron ("wget" of a public address) for this: the scheduler is a command, and no public address may run it.
