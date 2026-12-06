# Walnut CMS

A Persian-first, WordPress-like content management system built on Laravel with a React admin panel. It is designed to run on cheap cPanel shared hosting (no Node.js on the server) and to grow to a VPS with configuration changes only.

## Requirements

- PHP 8.3 or newer with the extensions Laravel 13 requires (`ctype`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `curl`, `intl`, `gd` for image work)
- Composer 2
- MySQL 8 or MariaDB 10.6 or newer
- Node.js 20 or newer and npm (development and build only, not needed on the production server)

## Setup (first time)

```bash
git clone https://github.com/nima-omidpour/walnut-core-cms.git
cd walnut-core-cms

composer setup        # composer install, .env from .env.example, app key, migrate,
                      # npm install, build the admin, publish the theme assets
```

Before `composer setup` runs its migration step, choose a database in `.env`:

- **MySQL or MariaDB:** set `DB_CONNECTION=mysql` and `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`.
- **SQLite (quickest for local work):** set `DB_CONNECTION=sqlite`, remove the other `DB_*` lines and run `touch database/database.sqlite`.

Then fill the database and create your first admin:

```bash
php artisan db:seed                    # roles, permissions, default categories and tags
php artisan tinker                     # create a Super Admin, for example:
>>> $u = App\Models\User::create(['name' => 'Admin', 'email' => 'admin@walnut.test', 'password' => 'a-long-password']);
>>> $u->assignRole('Super Admin');
```

## Running it

Choose one:

| Command                                                | What runs                                      | When to use it                           |
| ------------------------------------------------------ | ---------------------------------------------- | ---------------------------------------- |
| `composer dev`                                         | Laravel server, queue worker and Vite together | Everyday development                     |
| `php artisan serve` plus `npm run dev` (two terminals) | The same, in separate terminals                | When you want to see each log on its own |
| `npm run build`, then `php artisan serve`              | Laravel with the built admin, no Vite          | Checking the production build            |

Then open:

- Public site: http://127.0.0.1:8000
- Admin panel: http://127.0.0.1:8000/admin
- API reference: http://127.0.0.1:8000/docs/api

**Local admin login** (the Super Admin of the local development database only):

| Email               | Password              |
| ------------------- | --------------------- |
| `admin@walnut.test` | `Walnut-394d458ec7f0` |

This account exists only in a local database where it was created by hand. Never use these credentials on a live site: create the first admin there with its own strong password (see Setup).

Scheduled posts are published by the scheduler. Locally, keep `php artisan schedule:work` running in another terminal; on a server, add the cron entry `* * * * * php artisan schedule:run` (it also runs the queue; see `claude-code-docs/docs/11-cpanel-cron-guide.md`).

## Stopping it and freeing the ports

- Press **Ctrl+C** in the terminal that runs `composer dev`, `php artisan serve` or `npm run dev`.
- If it runs in the background or its terminal is gone:
    ```bash
    pkill -f "artisan serve"     # Laravel, port 8000
    pkill -f vite                # Vite, port 5173
    ss -ltnp | grep -E ':8000|:5173'   # shows anything still holding a port; stop it with kill <pid>
    ```

## After pulling changes

```bash
composer install && npm install
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder   # adds new permissions to the roles; never removes yours
php artisan theme:publish                               # when theme assets changed
```

For sample pages and posts on a local database: `php artisan db:seed --class=DemoContentSeeder` (it refuses to run in production).

## Checks before committing

| Command                            | Checks                                                                          |
| ---------------------------------- | ------------------------------------------------------------------------------- |
| `composer lint`                    | PHP code style (Pint)                                                           |
| `composer analyse`                 | PHP static analysis (Larastan)                                                  |
| `composer test`                    | PHP tests (Pest)                                                                |
| `npm run lint`                     | ESLint, Prettier and the RTL class check                                        |
| `npm run typecheck`                | TypeScript                                                                      |
| `npm run test`                     | Admin tests (Vitest)                                                            |
| `php artisan typescript:transform` | Regenerates `resources/admin/src/types/generated.ts` after a Data class changes |

## Folder layout

| Path                                 | Purpose                                                                              |
| ------------------------------------ | ------------------------------------------------------------------------------------ |
| `app/Core`                           | The kernel and every built-in feature (auth, users, content, themes, ...), always on |
| `app/Modules`                        | Optional modules a site switches on (a store, plugins)                               |
| `themes/`                            | Public site themes (`default` and any child themes)                                  |
| `resources/admin`                    | React + TypeScript admin panel source (Vite)                                         |
| `docs/` (in `claude-code-docs/docs`) | Product scope, architecture, data model and the task list                            |

Business logic lives in Actions (`app/Core/<Feature>/Actions`, or `app/Modules/<Module>/Actions`), never in controllers, Blade views or React components.

## Configuration notes

- Queue and cache use the database driver by default, so the application works without Redis on shared hosting.
- Keep `APP_DEBUG=false` and `APP_ENV=production` on any live site.
- Never commit `.env`. Only `.env.example` is tracked.

## Security

To report a vulnerability, see [SECURITY.md](SECURITY.md). Do not open a public issue for security problems.

## Licence

To be decided before the first release. Every dependency must use a permissive licence (MIT, BSD, Apache 2.0, ISC or OFL).
