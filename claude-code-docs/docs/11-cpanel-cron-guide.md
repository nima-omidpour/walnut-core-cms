# 11 cPanel cron and queue setup

Shared hosting cannot keep a background process running, so Walnut uses one cron line. Every minute it runs the scheduler, and the scheduler starts a short queue worker. Without this line, scheduled posts are not published and image sizes, sitemaps, cache purges and emails wait for ever. The dashboard's "Site health" card shows a warning until the line works.

## What runs every minute
`php artisan schedule:run` does the following (see `routes/console.php`):
1. Writes the scheduler heartbeat the health card reads.
2. Publishes scheduled posts whose time has come.
3. Starts due tasks: pruning old data (hourly and daily) and the daily sitemap build.
4. Last: `queue:work --stop-when-empty --max-time=50 --tries=3 --memory=128`. It processes waiting jobs, then stops when the queue is empty or after 50 seconds, so workers never pile up. It only runs when `QUEUE_CONNECTION=database` (the default); on a VPS with Redis, Supervisor or Horizon runs the workers instead.

Every task runs inside the scheduler's own PHP process, so hosts that disable  (common on shared hosting) work with the same single line. New scheduled commands must follow this too (see the note in ).

## Step by step in cPanel
1. **Find the PHP command.** In cPanel open **Select PHP Version** (or MultiPHP Manager) and make sure the domain uses **PHP 8.3 or newer**. The command-line PHP can be a different version from the website's. The usual paths are `/usr/local/bin/php` or `/opt/cpanel/ea-php83/root/usr/bin/php`. Ask your host if you are not sure; the path must be for PHP 8.3 or newer.
2. **Find the app folder.** It is the folder that contains the `artisan` file, for example `/home/ACCOUNT/walnut` (app above `public_html`) or `/home/ACCOUNT/public_html`. The File Manager shows the path at the top.
3. Open **Cron Jobs** (under Advanced).
4. Under **Add New Cron Job**, set **Common Settings** to **Once Per Minute (\* \* \* \* \*)**. All five time fields must be `*`.
5. In **Command**, enter (replace the two paths):

   ```
   /usr/local/bin/php /home/ACCOUNT/walnut/artisan schedule:run >> /dev/null 2>&1
   ```

   To keep a log for troubleshooting, write to a file instead of `/dev/null`: `>> /home/ACCOUNT/walnut/storage/logs/cron.log 2>&1` (and delete the file when you are done; it grows every minute).

6. Click **Add New Cron Job**.
7. Wait two minutes, then reload the admin dashboard. **Scheduler last ran** in the Site health card should show the current time with a green dot.

## Check that it works
- The Site health card says "Scheduler last ran" with a time less than two minutes old. It turns to a warning after five minutes without a run.
- Schedule a post for two minutes from now. It should be published within a minute of that time.
- Upload a large image: its smaller sizes appear within about a minute.

## Troubleshooting
| Problem | What to check |
| --- | --- |
| Health card still warns after five minutes | The paths in the command. Run the same command in cPanel's **Terminal** (if your host has one) and read the error. Remove `>> /dev/null 2>&1` or log to a file to see it. |
| "Could not open input file: artisan" | The path to `artisan` is wrong. Use the full path from the File Manager. |
| A PHP version or extension error | The cron PHP is older than 8.3 or lacks an extension. Use the `ea-php83` path from step 1. |
| Your host does not allow every minute | Some hosts allow only every 5 or 15 minutes. Use the shortest interval offered (for example `*/5 * * * *`). Scheduled posts then go live up to that many minutes late, and the health card's five-minute limit must not be exceeded, so every 5 minutes is the longest that stays green. |
| "Many background jobs are waiting" | The queue is longer than one minute's work. Wait a few minutes; if it stays, check `storage/logs/laravel.log`. |
| "Background jobs failed" | A job failed three times. The reason is in `storage/logs/laravel.log`. After fixing it, `php artisan queue:retry all`. |
| Cron emails arrive every minute | Add `>> /dev/null 2>&1` to the command, or set the cron email address in the Cron Jobs page. |
| The host's CPU limit is reached | Each run is short when nothing is waiting. If your plan is very small, use every 5 minutes. |

## Notes
- Do not add a second cron line for `queue:work`. The scheduler already starts it, and two workers only compete for the same jobs.
- After moving the site to another folder or server, update the paths in the cron line.
- Never use a URL-based cron ("wget" of a public address) for this: the scheduler is a command, and no public address may run it.
