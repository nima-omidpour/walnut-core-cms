# To do

Problems found outside the milestone tasks in `09-tasks.md`, for example while deploying a site. Each item says where it was seen and where to start. Remove an item when it is fixed (mention it in the fix's commit).

## Open

### Password error messages are in English (admin, new user)
- **Seen:** 2026-12-15, first deployment (goldencg.net), admin → Users → New user, password shorter than 12 characters.
- **What happens:** the form shows `The password must be at least 12 characters.` in English under the password field.
- **Likely cause:** the server's password rule (12 characters minimum, docs/07) uses Laravel's built-in validation messages, and the app has no Persian translation for them (`lang/` holds only `fa.json`, no `lang/fa/validation.php`). Check the other built-in messages the admin API can return as well, not only this one.
- **Also wrong:** the hint under the field says «حداقل ۸ نویسه.» (`resources/admin/src/i18n/locales/fa.ts`, `passwordHint`), and the form's own check in `resources/admin/src/features/users/UserForm.tsx` accepts 8, while the server requires 12. Hint, client check and server rule must agree.
- **Done when:** every validation error the admin API returns is in Persian (with Persian digits in the UI), and the user form asks for the same minimum as the server.

### The installer's token step names only cPanel
- **Seen:** 2026-12-15, installer step 1 on a DirectAdmin host.
- **What happens:** it says to open the file in «مدیر فایل هاست (سی‌پنل ← File Manager)». DirectAdmin users look for it under System Info & Files → File Manager.
- **Done when:** the text names the host's file manager without tying it to one panel.

### Module warnings fill the log before install
- **Seen:** 2026-12-15, `storage/logs/laravel.log` on a fresh host.
- **What happens:** every page before install writes `Could not read enabled modules; no modules were loaded.` with a missing `database.sqlite`, which hides real errors when the installer fails.
- **Done when:** the module kernel does not try to read the modules table (or does not log it) while the app is not installed.

### `dist/` is not in `.gitignore`
- **Seen:** 2026-12-15, after building the first release zip.
- **What happens:** `scripts/release/build-release.sh` writes `dist/walnut-<version>.zip`, which `git status` lists as untracked; a careless `git add -A` would commit it.
- **Done when:** `dist/` is ignored.
