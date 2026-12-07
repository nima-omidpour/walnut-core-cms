# Developer documentation

How to extend Walnut CMS without editing the core. Everything here works on shared hosting: no Node.js on the server.

| Guide | For |
| --- | --- |
| [Build a module](building-a-module.md) | New behaviour: content types, settings, permissions, API endpoints |
| [Build a theme](building-a-theme.md) | The look of the public site, including child themes |
| [Build a block](building-a-block.md) | A new kind of block in the editor |
| [Admin API guide](admin-api.md) | Calling `/api/admin/v1` and the generated OpenAPI reference |
| [Hooks and events](../10-hooks.md) | Reacting to the core and changing its data |

Local setup is in the project [README](../../../README.md). Architecture decisions are in [`../adr/`](../adr/README.md).

## Ground rules

- The core lives in `app/Core`, optional modules in `app/Modules`. Do not edit the core to add a feature.
- Business logic goes in Actions, never in controllers, Blade views or React components.
- Every admin API route is authorised by a policy or gate.
- Never call foreign services at runtime (fonts, CDNs, captchas, analytics).
- Use logical CSS (`margin-inline-start`, Tailwind `ms-`/`pe-`/`start-`), never `left`/`right`.
- Modules and themes run with full application privileges. There is no sandbox: install only code you trust.
- Dependencies must use permissive licences (MIT, BSD, Apache 2.0, ISC, OFL).

## Limits in this version

- The admin is compiled. A module cannot add its own React screens, dashboard card components or block editors without rebuilding the admin. Blocks, content types and settings fields are drawn from their PHP declarations.
- Modules and themes are installed by copying their folder. Zip upload and Composer distribution come later.
