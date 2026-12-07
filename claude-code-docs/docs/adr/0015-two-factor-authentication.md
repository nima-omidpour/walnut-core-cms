# 0015 Two-factor authentication

## Context
Task 3.6 asks for TOTP two-factor authentication: setup with a QR code, recovery codes, enforcement per role (required for Admin by default) and a "trust this device" option (signed, 30 days, revoked on password change). docs/07 adds the acceptance criteria: secrets and recovery codes encrypted at rest, a code accepted once only, attempts throttled like logins, an email when 2FA settings change, password confirmation before changing your own 2FA, and no 2FA secrets in logs. docs/02 listed Fortify for 2FA, and ADR 0002 deferred that choice to this task.

## Decision
- **No Fortify.** Fortify's 2FA assumes its own login pipeline. Ours (ADR 0002) has mobile login, per-account cooldowns and enumeration-safe answers, so Fortify would need most of its pieces overridden, and it has no per-role enforcement or trusted devices. We use the same two libraries Fortify uses, directly:
  - `pragmarx/google2fa` (MIT) for TOTP (RFC 6238: SHA-1, 6 digits, 30 seconds, one step of drift either side);
  - `bacon/bacon-qr-code` (BSD-2-Clause) to draw the QR code as SVG on the server. No foreign QR or OTP service is called (hard rule 3).
- **Storage** (`users`):
  - `two_factor_secret` (160-bit base32) and `two_factor_recovery_codes` (JSON list) use the `encrypted` cast;
  - `two_factor_confirmed_at` is null until the setup is confirmed with a code;
  - `two_factor_last_used_step` stores the time step of the last accepted code.
  - All four are `$hidden`. They are not tracked by the activity log, whose changes are written by the actions instead.
- **No replay:** a code is accepted only if its time step is later than the stored one. The step is written with a conditional `UPDATE … WHERE step < new`, so two requests racing with the same code cannot both pass.
- **Recovery codes:**
  - eight codes like `k7m2p-x9qrt`, from an alphabet without look-alike characters;
  - each works once and is removed under a row lock;
  - shown once, when made, with copy and download; new ones replace the old;
  - using one emails the owner with the number left.
- **Sign-in:**
  - `POST /admin/login` with a right password and 2FA on answers `{ "two_factor": true }` and signs nobody in. The session (with a fresh ID) holds a challenge for 10 minutes: the user id plus an HMAC of the password hash, so a password change in between ends it.
  - `POST /admin/two-factor-challenge` takes `code` or `recovery_code` and `trust_device`, then signs in through `CompleteLogin`: regenerated session, timeouts started, login logged with `via` (`password`, `two_factor_code`, `recovery_code`, `trusted_device`).
  - Code attempts use the login limits (`AttemptThrottle`, shared with `LogIn`): 5 per minute per IP and per account; 10 failures in 15 minutes start a 15-minute cooldown and email the owner. Never a permanent lock.
- **Trusted devices** (`TrustedDevices`):
  - A per-account cookie, `walnut_trusted_<hash>` (HttpOnly, `SameSite=Lax`, `Secure` like the session, path `/admin`), encrypted by the web middleware.
  - Its value is `id|expiry|HMAC(APP_KEY)`. The HMAC covers the id, the expiry, the password hash and `two_factor_confirmed_at`, so the cookie stops working after 30 days, when the password changes (any path: reset, the users screen, a rehash) and when 2FA is turned off or set up again.
- **Per-role enforcement:**
  - `roles.requires_two_factor`, true for Super Admin and Admin by default. The migration sets it on existing installs and `SeedDefaultRoles` on new ones. A later change by an Admin is kept.
  - It is edited on the roles screen. On Super Admin only this field can change, and only by a Super Admin.
  - A user with such a role and no 2FA can sign in but gets 403 `two_factor_setup_required` from every `/api/admin/v1` route except `/me` and their own `me/two-factor` routes (`RequireTwoFactorSetup`, in `AdminApi::middleware()`). The admin shows only the setup screen.
  - Signing in in that state marks the password as confirmed, so the setup does not ask for it again straight away.
- **Endpoints** (own account, open to every signed-in user, each behind `password.confirm`):
  - `POST /api/admin/v1/me/two-factor` starts a setup and returns `{ secret, qr_code }`. The QR code is an SVG data URI shown in an `<img>`, never inserted as markup.
  - `POST /api/admin/v1/me/two-factor/confirm` takes `{ code }`, is throttled to 6 per minute, and returns `{ recovery_codes }`.
  - `POST /api/admin/v1/me/two-factor/recovery-codes` makes new codes.
  - `DELETE /api/admin/v1/me/two-factor` turns 2FA off.
  - `GET /me` carries `two_factor: { enabled, required, recovery_codes_left }`.
- **Lost phone and lost codes:**
  - `DELETE /api/admin/v1/users/{user}/two-factor` (`users.update`, `password.confirm`, and only for a user at or below the actor's level) turns it off. It is logged as `two_factor_reset` and the user is emailed.
  - For the last Super Admin, `php artisan walnut:two-factor-reset {email}` does the same from the server's shell.
- **Notifications and log:** `TwoFactorChangedNotification` (queued) when 2FA is turned on or off, reset by an administrator, or given new recovery codes, and when a recovery code is used. Auth log events: `two_factor_failed`, `two_factor_cooldown`, `two_factor_enabled`, `two_factor_disabled`, `two_factor_recovery_codes`, `two_factor_recovery_used`. None of them contain a code or the secret.

## Consequences
- After the migration, every Super Admin and Admin must set up 2FA at their next request to the admin. Each needs an authenticator app (any TOTP app works offline).
- Losing `APP_KEY` makes every secret unreadable; those users then need a reset (docs/12).
- The emails need a working queue worker, like the other security emails.
- The server clock must be roughly right (±30 seconds). Hosts normally sync it.
- "Tests for bypass attempts" from the task are left to the owner, per the project's testing rule. Cases to cover:
  - the API with 2FA required but not set up;
  - the challenge without a password step, after it expired, or after a password change;
  - a replayed code, and the same code in two parallel requests;
  - a reused recovery code;
  - a forged, expired or other-account trusted-device cookie, and one from before a password change;
  - throttling and cooldown;
  - Super Admin role edits by an Admin;
  - resetting a user above the actor's level.
