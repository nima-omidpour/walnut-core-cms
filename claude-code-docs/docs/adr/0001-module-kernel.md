# 0001 Module kernel

## Context
Every feature (content, media, SEO, later a store) is a module, so the core needs one way to discover modules, decide which ones run on a site, and register what they bring. It must work on shared hosting (no shell needed in the end, database queue and cache) and one broken module must not take a site down.

## Decision
- **Location:** `app/Core/Modules`. Modules live in `app/Modules/<Name>/` with a `module.json`; the folder is configurable through `walnut.modules.path`.
- **`module.json`:**
  ```json
  {
      "name": "Blog",
      "version": "1.2.0",
      "requires": { "core": "^0.1" },
      "dependencies": { "Media": "^1.0" },
      "provider": "App\\Modules\\Blog\\BlogServiceProvider",
      "permissions": ["blog.view", "blog.edit"]
  }
  ```
  `name` (StudlyCase, equal to the folder), `version` (strict semver) and `requires.core` (Composer-style constraint, checked against `walnut.version`) are required. `dependencies` maps module names to constraints. Permissions must start with the module's snake-case name, so a module cannot claim another module's or the core's permissions. Invalid manifests report every problem at once.
- **State:** the `modules` table (name, version, enabled, installed_at). A module is loaded only when its row is enabled. A missing table (fresh install, installer) or an unreachable database means no modules load, so the installer can still run.
- **Loading** (`ModuleKernel`, at boot, in dependency order): permissions go into `PermissionRegistry` (synced to spatie/laravel-permission in task 0.8), `database/migrations` is added to the migrator, the provider is registered, and `routes/web.php` is loaded with the `web` middleware.
- **Admin API routes** are not auto-registered yet. Task 0.9 adds the `/api/admin/v1` group with authentication; until then a module's provider registers anything beyond web routes itself. This avoids exposing admin endpoints before auth exists.
- **Dependency resolution:** a depth-first topological sort. Missing dependencies, dependency cycles, unmet dependency versions and unmet core versions are errors. Order is deterministic (alphabetical between independent modules).
- **Failure isolation:** at boot, a module with an invalid manifest or a dependency problem is logged and skipped; the rest of the site keeps working. `EnableModule` and `DisableModule` throw instead, so the person enabling sees the reason.
- **Enable/disable:** `EnableModule` requires every dependency to be enabled first and loads the module in the running process. `DisableModule` refuses while enabled modules depend on it, keeps the module's tables and data, and takes effect from the next request. Both clear the route cache. CLI: `module:list`, `module:enable`, `module:disable`. Migrations are registered on enable but run with `php artisan migrate` (the admin screen and installer will run them later).
- **Library:** `composer/semver` (MIT) for versions and constraints.

## Consequences
- Every request reads the enabled modules with one small query. If that ever shows up in profiling, cache the list in `bootstrap/cache`.
- Disabling does not unload code from a running process; it takes effect on the next request.
- Uninstall (dropping a module's tables) is not part of this decision; it comes with module distribution later.
