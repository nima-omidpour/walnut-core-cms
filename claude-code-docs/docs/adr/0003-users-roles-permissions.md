# 0003 Users, roles and permissions

## Context
Task 0.8 adds users, roles and permissions on top of authentication (ADR 0002). docs/07 "Authorisation" requires Policies everywhere, a permission matrix test, and no privilege escalation: nobody can grant what they lack, edit a higher role, or remove the last Super Admin.

## Decision
- **Package:** spatie/laravel-permission 8 with a project `Role` model (`App\Core\Users\Models\Role`) that adds `level` and `is_system`.
- **Permissions** are named `module.action`. The core declares `users.*` and `roles.*`; modules declare theirs in `module.json`. Everything declared goes into `PermissionRegistry`, and `SyncPermissions` copies it to the `permissions` table (seeder, `php artisan permissions:sync`, and whenever a module is enabled) and gives all of it to Super Admin. It is additive, so disabling a module keeps its permission rows.
- **Roles:** Super Admin (level 100), Admin (80), Editor (50), Author (20), seeded by `RolesAndPermissionsSeeder` (safe to re-run; it only adds missing default permissions). Admin gets `users.*` and `roles.*`. Editor and Author get nothing yet; each later module grants its defaults when it ships. A user's level is the highest level among their roles.
- **No Gate::before super-admin bypass.** Super Admin holds every permission through its role, so Policies still apply to Super Admin (for example "nobody deletes themselves").
- **Authorisation** is a `can:` middleware on every route (UserPolicy, RolePolicy), placed before `password.confirm`, so a user without the permission gets 403 rather than a 423 hint. Changes to users and roles need a recent password confirmation (423), as docs/07 requires.
- **Escalation rules** (`PrivilegeGuard`, used by the Actions; violations answer 403 `privilege_escalation`):
  - roles can be assigned only at or below the actor's level, and only if the actor holds every permission the role carries;
  - a role's permissions can be extended only with permissions the actor holds (removing is always allowed);
  - a custom role must be created below the actor's own level, and an existing role cannot be edited if it is above the actor;
  - users above the actor's level cannot be edited or deleted; nobody changes their own roles or status, or deletes themselves;
  - Super Admin is protected: it cannot be edited or deleted by anyone; system roles cannot be renamed, re-levelled or deleted.
- **Last Super Admin:** cannot be deleted, lose the role or be deactivated (422 `last_super_admin`). Inactive Super Admins do not count. Over HTTP only an active Super Admin may act on a Super Admin, so this is a safety net for races and non-HTTP callers.
- **Locking:** `users.is_active`. An inactive user cannot sign in (same error as a wrong password), and an already signed-in user is signed out on their next request, whatever the session driver.
- **Sessions:** changing a user's roles, status or password, or deleting them, deletes their database sessions. Permissions are read from the database on every request, so role changes also apply at once with other drivers.
- **API** (`/api/admin/v1`): `users` and `roles` (list, show, create, update, delete), `permissions` (declared permissions grouped by module). Lists accept `filter[...]`, an allow-listed `sort`, and `page[number]` / `page[size]` (max 100). Responses use `data`, `meta` and `links`. Task 0.9 standardises the envelope and error codes across the API.
- **Role user counts** come from the pivot table, not `Role::withCount('users')`: that relation asks the package for the user model of the *default guard*, which is `sanctum` after `auth:sanctum` ran, and that guard has no user provider.
- **Permission matrix:** `tests/Support/PermissionMatrix.php` lists every route and its permission. `PermissionMatrixTest` walks the real routes and fails for any `/api/admin/v1` route that is missing, then proves each one: 401 for guests, 403 without the permission, and allowed with only that permission.
- **Seeding** creates roles only, never a default user: a seeded account with a known password would be a back door. The first Super Admin is created by the installer (task 2.1).

## Consequences
- Every `/api/admin/v1` route added later must have a `can:` middleware and a row in the matrix.
- Editors and Authors can do nothing in the admin until content permissions arrive in M1.
- Email-change notifications (docs/07) are not part of this task.
