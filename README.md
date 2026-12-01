# Walnut CMS

A Persian-first, WordPress-like content management system built on Laravel with a React admin panel. It is designed to run on cheap cPanel shared hosting (no Node.js on the server) and to grow to a VPS with configuration changes only.

## Requirements

- PHP 8.3 or newer with the extensions Laravel 13 requires (`ctype`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `curl`, `intl`, `gd` for image work)
- Composer 2
- MySQL 8 or MariaDB 10.6 or newer
- Node.js 20 or newer and npm (development and build only, not needed on the production server)

## Setup

```bash
git clone https://github.com/nima-omidpour/walnut-core-cms.git
cd walnut-core-cms

composer install
cp .env.example .env
php artisan key:generate

# Edit .env: set DB_DATABASE, DB_USERNAME and DB_PASSWORD for your MySQL/MariaDB database.

php artisan migrate
php artisan serve
```

The application is then available at http://localhost:8000.

Frontend tooling (the React admin) is added in later tasks; the steps above are enough for the backend skeleton.

## Folder layout

| Path                                 | Purpose                                                                                           |
| ------------------------------------ | ------------------------------------------------------------------------------------------------- |
| `app/Core`                           | Framework-level code shared by every module: kernel, hooks, settings, permissions                 |
| `app/Modules`                        | Feature modules (content, media, menus, SEO, ...), each with its own Actions, Policies and routes |
| `themes/`                            | Public site themes (`default` and any child themes)                                               |
| `resources/admin`                    | React + TypeScript admin panel source (Vite)                                                      |
| `docs/` (in `claude-code-docs/docs`) | Product scope, architecture, data model and the task list                                         |

Business logic lives in Actions under `app/Modules/<Module>/Actions`, never in controllers, Blade views or React components.

## Configuration notes

- Queue and cache use the database driver by default, so the application works without Redis on shared hosting.
- Keep `APP_DEBUG=false` and `APP_ENV=production` on any live site.
- Never commit `.env`. Only `.env.example` is tracked.

## Security

To report a vulnerability, see [SECURITY.md](SECURITY.md). Do not open a public issue for security problems.

## Licence

To be decided before the first release. Every dependency must use a permissive licence (MIT, BSD, Apache 2.0, ISC or OFL).
