# 0018 Extensions folder and compatibility with core updates

## Context
Many sites run this core, and each may need its own theme and modules. A core update must reach every site without overwriting a site's code. Until now a site's code had to sit in `themes/` and `app/Modules/`, beside the core's own, so nothing could tell the two apart. Releases are built with an authoritative class map and shared hosting has no Composer, so new classes could not be autoloaded there.

## Decision
- **Folder:** `extensions/modules/<Name>/` and `extensions/themes/<slug>/` hold one site's own code (config `walnut.extensions.path`, `WALNUT_EXTENSIONS_PATH`). Their formats are the same as the core's (`module.json`, `theme.json`).
- **Ownership:** `app/Modules/` and `themes/` belong to the core and are replaced by updates. `extensions/` belongs to the site. A core release ships it empty (the release script fails otherwise), and the updater (task 3.9) must never delete or overwrite anything inside it.
- **Repositories:** the core repository ignores the folder. Each site keeps its extensions in its own repository, copied or symlinked into a core install.
- **Classes:** `Extensions\<Name>\...` is loaded from `extensions/modules/<Name>/` by the core's own PSR-4 loader (`ExtensionAutoloader`), so a site needs no Composer step. Extensions cannot bring Composer packages of their own.
- **Names:** a core module or theme wins over an extension with the same name (for modules the skip is logged), so a site cannot replace the `default` fallback theme or a core module. Name extensions after the site or the vendor.
- **Compatibility:** extensions declare `requires.core`. What they may rely on is the public contract: block types and fields, content type and settings registration, module and theme manifests, hooks (docs/10), events, and the variables the core views receive. From 1.0 an incompatible change to it needs a new major version, with the old way deprecated for at least one minor version first. Before 1.0 any minor version may break it, which is what `^0.1` already means.

## Consequences
- An extension that does not accept the new core version is skipped after an update (a theme falls back to `default`) and logged. Test a release candidate against each site's extensions before publishing the release.
- Backups do not include `extensions/`; the site's repository is its copy.
- A release has no way to run a site's build tools or ship custom React editors: extensions commit their built assets, and their blocks use the generic form.
- Static analysis, formatting and tests of the core leave `extensions/` out; a site's repository checks its own code (`scripts/ci/forbidden-patterns.sh <root>` also works there).
- Enabling a module still needs `php artisan module:enable`; hosts without a shell need an admin screen for it.
