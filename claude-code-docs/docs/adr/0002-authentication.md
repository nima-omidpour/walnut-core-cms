# 0002 Authentication

## Context
The admin SPA signs in with Sanctum's cookie (SPA) mode on the same domain. docs/07 "Authentication and sessions" sets the acceptance criteria: email or mobile login, throttling with a cooldown but never a permanent lock, no user enumeration, idle and absolute session timeouts, a local password policy, password confirmation for sensitive actions, and logged logins.

## Decision
- **Location:** `app/Core/Auth` (always on, not a toggleable module). Business logic is in Actions (`LogIn`, `LogOut`, `SendPasswordResetLink`, `ResetPassword`, `ConfirmPassword`); controllers are thin.
- **Endpoints** (web middleware: session + CSRF; the SPA first calls `GET /sanctum/csrf-cookie`):
  | Method and path | Purpose |
  | --- | --- |
  | `POST /admin/login` | `login` (email or mobile) + `password`; returns the user |
  | `POST /admin/logout` | ends the session (204) |
  | `POST /admin/forgot-password` | always the same answer; queued email |
  | `POST /admin/reset-password` | token + email + new password |
  | `POST /admin/confirm-password` | opens the 15-minute window for sensitive actions (204) |
  | `GET /api/admin/v1/me` | signed-in user and the permissions they pass |
- **No Fortify.** docs/02 listed Fortify for 2FA and password reset. Password reset uses Laravel's password broker directly (which Fortify itself wraps), because the login flow needs mobile login, per-account cooldown and enumeration-safe responses that would otherwise mean overriding most of Fortify. Two-factor (task 3.6) kept this choice: see ADR 0015. With 2FA on, `POST /admin/login` answers `{ "two_factor": true }` and `POST /admin/two-factor-challenge` finishes the sign-in.
- **Mobile login:** mobiles are stored normalised (`09xxxxxxxxx`). Input with `+98`/`0098`/`98`, spaces, dashes and Persian or Arabic digits is normalised first.
- **Throttling** (`LogIn`): 5 failed attempts per minute per IP and per account; 10 failures on one account within 15 minutes start a 15-minute cooldown and a queued email to the owner. Unknown accounts are throttled identically (keys are hashes of what was typed) and get the same 422 message; a dummy bcrypt check keeps the timing similar. A success clears the account's failure count. 429 responses carry `Retry-After` and `code: too_many_requests` (the same code as every other rate limit, ADR 0004).
- **Sessions:** the session ID is regenerated on login; logout invalidates the session and the CSRF token. `EnforceSessionTimeouts` (web and api groups) ends the session after 60 idle minutes (`SESSION_LIFETIME`) or 12 hours after login (`AUTH_ABSOLUTE_TIMEOUT`); admin/API requests then get 401 `code: session_expired`, public pages continue as a guest. "Remember me" is not offered. The session cookie name is unique per install (derived from `APP_KEY`), `HttpOnly`, `SameSite=Lax`, and `Secure` by default when `APP_URL` is HTTPS.
- **Password policy** (`PasswordPolicy` rule): at least 12 characters, no composition rules, not in the bundled common-password list (`resources/security/common-passwords.txt`, from SecLists, MIT, checked offline), and at most 72 bytes under bcrypt (rejected with a clear message, never truncated).
- **Password reset:** tokens expire after 60 minutes, work once, and both endpoints are throttled (5 per minute). A reset rotates the remember token, deletes the user's database sessions (other drivers rely on the `auth.session` password-hash check), and queues a "password changed" email.
- **Password confirmation:** `password.confirm` is replaced by `RequirePasswordConfirmation`, which answers 423 with `code: password_confirmation_required` when no confirmation happened in the last `AUTH_PASSWORD_TIMEOUT` seconds (900).
- **Proxies and hosts:** `TrustConfiguredProxies` trusts only `TRUSTED_PROXIES` (empty by default), so forged `X-Forwarded-For` headers cannot dodge rate limits. `trustHosts()` accepts only the `APP_URL` host and its subdomains in production.
- **Activity log:** spatie/laravel-activitylog 4.x (5.x needs PHP 8.4). Log name `auth`; events `login`, `login_failed` (with what was typed, never the password), `login_cooldown`, `logout`, `session_expired`, `password_reset`, `password_confirmed`, each with IP and user agent.
- **Strict models:** `Model::shouldBeStrict()` outside production.

## Consequences
- Sessions created before this change start their timeout clock on their next request.
- Security emails need a working queue worker (cron on shared hosting, task 2.3).
- Login from a new device notifications come later (docs/07). 2FA shipped in task 3.6 (ADR 0015).
- Sessions are ended on privilege changes (roles, status, password) by task 0.8; see ADR 0003.
