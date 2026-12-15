# To do

Problems found outside the milestone tasks in `09-tasks.md`, for example while deploying a site. Each item says where it was seen and where to start. Remove an item when it is fixed (mention it in the fix's commit).

## Open

### No "forgot password" in the admin
- **Seen:** 2026-12-15, first deployment (goldencg.net), `/admin/login`.
- **What happens:** the login page has no "forgot password" link, and there is no page to set a new password. The server side exists (`POST /admin/forgot-password`, `POST /admin/reset-password`, ADR 0002), and the reset email links to `/admin/reset-password?token=…&email=…` (`app/Core/Auth/Notifications/ResetPasswordNotification.php`), but the admin app has no screen at that address. A user who forgets the password cannot recover on their own; today only someone with server access can help.
- **Done when:** the login page links to a "forgot password" screen (email or mobile, the same answer whether or not the account exists, as the endpoint already does), and `/admin/reset-password` takes the token from the link and sets a new password with the same rules as the server (12 characters, see the next item). RTL, light and dark, Persian messages.

### No way to delete a user in the admin
- **Seen:** 2026-12-15, first deployment (goldencg.net), admin → Users, removing a test account.
- **What happens:** the users list and the user form have no delete action. The server side exists: `DELETE /api/admin/v1/users/{user}` (`DeleteUser` action, `users.delete` policy, password confirmation, ADR 0003), but `resources/admin/src/features/users/` (`UsersPage.tsx`, `UserForm.tsx`, `api.ts`) never calls it. Until then a user can only be deactivated.
- **Done when:** a user with `users.delete` can delete another user from the list or the form, after a confirm dialog and the password confirmation (423) the endpoint asks for; the button is hidden where the policy refuses (self, higher roles, the last Super Admin) and the 422 `last_super_admin` error shows in Persian. RTL, light and dark.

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
