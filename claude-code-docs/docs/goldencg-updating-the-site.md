# goldencg.net: updating the site, step by step

How to put new code on goldencg.net after a change. It covers the two parts of the site separately:

- **The core** (Walnut CMS, the `walnut-core-cms` repository): updated with a **patch zip**.
- **Golden** (the module and theme, the `golden-v2` repository): updated with **`golden.zip`**.

Do only the part that changed. If both changed, do the core first, then Golden.

The one-off cron jobs used below are explained in `goldencg-oneoff-commands.md` (section "How to run any of them"). The general update rules are in doc 13, section 9.

---

## Words used here

| Word | Meaning |
|---|---|
| **Patch zip** | `walnut-patch-<from>-<to>.zip`: only the core files that changed since the version on the server. Built on your computer by `scripts/release/build-patch.sh`. |
| **Patch note** | `walnut-patch-<from>-<to>.txt`, made next to the zip. It lists the files and holds the **one cron command** to run on the server. |
| **The `live` tag** | A git tag in `walnut-core-cms` that marks the commit the server runs. The script compares your latest commit with it. It must always point at what is really on the server. |
| **`<from>` and `<to>`** | Short commit ids. `<from>` is the `live` tag (the server today), `<to>` is your latest commit (the server after the update). |

---

## Part 1. Update the core with a patch zip

### Before the first patch (only once)

A patch only adds what changed since the `live` tag. So the server must first run exactly the commit that `live` points at.

- The tag `live` was set to `9f3dec2`, the commit the full `dist/walnut-0.1.0.zip` was built from.
- If you have **not** uploaded that full zip yet, upload it once (doc 13, section 9, way A), run the cache-clear cron job, and then use patches from then on.
- If the server runs some other version, move the tag to that commit first: `git tag -f live <commit> && git push -f origin live`.

### Step 1. Commit everything

All changes must be committed. The script refuses to run with uncommitted changes, because the patch is made from the latest commit.

### Step 2. Build the patch zip on your computer

In a WSL terminal:

```bash
cd ~/projects/walnut/walnut-core-cms
source ~/.nvm/nvm.sh
```

If `composer dev` is running, move its `public/hot` file aside (do not stop the dev server):

```bash
mv public/hot /tmp/hot.bak
```

Build the patch:

```bash
bash scripts/release/build-patch.sh
```

Put `public/hot` back:

```bash
mv /tmp/hot.bak public/hot
```

The script prints the patch note at the end. You now have two files in `dist/`:

- `walnut-patch-<from>-<to>.zip`: upload this.
- `walnut-patch-<from>-<to>.txt`: keep it open, you need its cron command in step 6.

What the zip contains:

| Always | The changed files, and `vendor/composer` (the class list PHP uses to find classes: without a fresh one, a new class does not load on the server). |
|---|---|
| When the admin's code changed | The whole `public/build` (the script runs `npm run build` itself). |
| When `composer.json` or `composer.lock` changed | The whole `vendor/`. The zip is then much bigger. |
| Never | Docs, tests, tooling, `.env`, `storage`, `public/media`, `extensions`. |

If the script says "nothing a server needs changed", there is nothing to upload: only docs or tests changed.

### Step 3. Make a backup

In the admin: **Backups → Back up now**, then download the file. Do this every time; it is the way back if something goes wrong.

### Step 4. Upload the patch zip

1. DirectAdmin → **File Manager**.
2. Open the folder `walnut` (`/home/goldecf/walnut`).
3. **Upload** → choose `walnut-patch-<from>-<to>.zip` from `dist/` on your computer.

### Step 5. Extract it over the old files

1. In `walnut`, right-click the zip → **Extract**.
2. The destination must be `/walnut` itself (not a new folder).
3. Choose **Merge and overwrite** (or tick **Overwrite**). Without it, files that already exist are skipped silently and the update does nothing.
4. Delete the zip from `walnut` afterwards, and empty the **Trash Bin**.

### Step 6. Run the cron command from the patch note

**Run this in every core update, without exception.** It is what makes the new files take effect:

| Part of the command | What it does |
|---|---|
| `migrate --force` | Adds new database tables or columns. Says "Nothing to migrate" when there is nothing new. |
| `cache:clear`, `view:clear`, `config:clear`, `route:clear` | Make the site stop using old compiled code, views, settings and routes. |
| `page-cache:clear` | Removes the saved copies of public pages. Without it visitors can see the old pages for up to a day. |
| `rm -f ...` (only when the patch deleted files) | Removes the files the update deleted. A zip cannot delete files. |

Skipping it is the usual reason an update "did nothing", or the site shows half old and half new.

**Take the command from this update's own `.txt` file, never from an old copy:** the line changes when a patch deletes files.

**Paste only that one line.** In the `.txt` file it is the long line after step 3 that starts with `cd /home/goldecf/walnut && (`. The cron command box accepts a single line: pasting the whole `.txt` file gives the error "The command cannot contain any newline characters".

For a patch that deleted no files, the line is:

```
cd /home/goldecf/walnut && (/opt/alt/php83/usr/bin/php artisan migrate --force && /opt/alt/php83/usr/bin/php artisan cache:clear && /opt/alt/php83/usr/bin/php artisan view:clear && /opt/alt/php83/usr/bin/php artisan config:clear && /opt/alt/php83/usr/bin/php artisan route:clear && /opt/alt/php83/usr/bin/php artisan page-cache:clear) >> storage/logs/oneoff.log 2>&1
```

1. DirectAdmin → **Advanced Features → Cron Jobs → Create**.
2. Schedule: every minute, `* * * * *` (`*` in all five time boxes).
3. Command: the one line described above. Check that the box holds nothing else.
4. Press **Create**, then wait 1–2 minutes.
5. Open `walnut/storage/logs/oneoff.log` in File Manager and read it. Good output is a migrations line ("Nothing to migrate" is fine) and one line per cleared cache. If you see `ERROR` or a PHP error, stop and send the log.
6. **Delete the cron job.** Keep only the permanent `schedule:run` job. A one-off job left in place runs every minute.
7. Delete `oneoff.log`.

Golden updates use a different command (it adds `theme:publish golden`): see Part 2, step 3.

### Step 7. Test the site

1. Open https://goldencg.net and press **Ctrl+F5**.
2. Try what the update changed (for example, send a form).
3. Sign in to the admin as a Super Admin, then once as a lower role (Author or Editor). Some errors only show for lower roles.
4. If a page answers 500: File Manager → `walnut/storage/logs/laravel.log`, read the last `production.ERROR` line (never paste the whole log anywhere public).

### Step 8. Move the `live` tag (on your computer)

Only after the update works on the server. The patch note prints the exact line; it looks like:

```bash
cd ~/projects/walnut/walnut-core-cms
git tag -f live <to> && git push -f origin live
```

Skipping this step makes the next patch include the same files again (harmless). Moving it **before** the update is on the server makes the next patch miss files (harmful).

---

## Part 2. Update Golden (module and theme) with golden.zip

Golden is small, so it is always sent whole.

### Step 1. Build the theme and the zip on your computer

```bash
cd ~/projects/walnut/golden-v2
source ~/.nvm/nvm.sh
npm run lint
npm run build
```

Raise `version` in `extensions/themes/golden/theme.json` when the theme's files changed (browsers then load the new CSS and JS). Commit, then build the zip:

```bash
git archive --format=zip -o ../walnut-core-cms/dist/golden.zip HEAD extensions/
```

### Step 2. Upload and extract

1. File Manager → `walnut` → **Upload** `golden.zip` from `walnut-core-cms/dist/`.
2. Right-click → **Extract** into `/walnut` with **Merge and overwrite**. It fills `walnut/extensions/modules/Golden` and `walnut/extensions/themes/golden`.
3. Delete the zip and empty the Trash Bin.

### Step 3. Run the Golden update cron command

Run this in **every** Golden update. It is a different command from the core's: it adds `theme:publish golden`, which copies the theme's files to the public folder, so the new CSS, JavaScript and pictures are served. Paste **only this one line** into the cron Command box:

```
cd /home/goldecf/walnut && (/opt/alt/php83/usr/bin/php artisan migrate --force && /opt/alt/php83/usr/bin/php artisan theme:publish golden && /opt/alt/php83/usr/bin/php artisan cache:clear && /opt/alt/php83/usr/bin/php artisan view:clear && /opt/alt/php83/usr/bin/php artisan page-cache:clear) >> storage/logs/oneoff.log 2>&1
```

| Part of the command | What it does |
|---|---|
| `migrate --force` | Adds new database tables or columns of the Golden module (says "Nothing to migrate" when there is nothing new). |
| `theme:publish golden` | Copies `extensions/themes/golden/assets` to `public/themes/golden`. Without it the site keeps the old CSS and JavaScript. |
| `cache:clear`, `view:clear`, `page-cache:clear` | Stop the site using old data, compiled views and saved page copies. |

1. DirectAdmin → **Advanced Features → Cron Jobs → Create**, `*` in all five time boxes, the line above in **Command**, **Create**.
2. Wait 1–2 minutes, then read the end of `walnut/storage/logs/oneoff.log`. Good output: `golden: 39 file(s) published.` (the number can differ) and lines saying the caches were cleared.
3. **Delete the cron job** and delete `oneoff.log`.

The first time only (when the module was never enabled), put `/opt/alt/php83/usr/bin/php artisan module:enable Golden &&` at the start of the list. The same command is kept in `goldencg-oneoff-commands.md`, section "Update the Golden module and theme".

### Step 4. Test

Open the site, press **Ctrl+F5**, and check the pages and forms the change touched.

---

## Quick checklist

Core:

- [ ] Everything committed
- [ ] `public/hot` moved aside, `bash scripts/release/build-patch.sh`, `public/hot` back
- [ ] Backup made and downloaded
- [ ] Zip uploaded into `walnut/` and extracted with **Merge and overwrite**
- [ ] Cron command from the patch note run, log read, **job deleted**, log deleted
- [ ] Site and admin tested (also as a lower role)
- [ ] `git tag -f live <to> && git push -f origin live`

Golden:

- [ ] `npm run lint && npm run build`, theme version raised, committed
- [ ] `git archive ... golden.zip`
- [ ] Uploaded, extracted with **Merge and overwrite**
- [ ] Golden update cron command run, **job deleted**, log deleted
- [ ] Site tested with Ctrl+F5

## When something goes wrong

| What you see | What to do |
|---|---|
| The update "did nothing" | The extraction skipped existing files: extract again with **Merge and overwrite**, then run the cron command again. Or the cron command was never run: run it (it is needed in every update). |
| Cron error "The command cannot contain any newline characters" | You pasted more than the one line. Empty the Command box (Ctrl+A, Delete) and paste only the `cd /home/goldecf/walnut && (...)` line. |
| 500 on every page after the update | Read the last `production.ERROR` in `walnut/storage/logs/laravel.log`. A "Class ... not found" means `vendor/composer` was not extracted: extract the patch again. |
| The admin has no styling | `public/build` was not extracted completely: extract the patch again, run the cron command, press Ctrl+F5. |
| Pages still show the old version | The caches were not cleared: run the cron command again. Press Ctrl+F5. |
| The script says `'live' is not a commit or tag` | Create it at the commit the server runs: `git tag live <commit> && git push origin live`. |
| You are not sure what the server runs | Upload the full release zip once (doc 13, section 9, way A) and set `live` to the commit it was built from. |
