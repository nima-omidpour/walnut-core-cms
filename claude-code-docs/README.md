# Files to give Claude Code

Put `CLAUDE.md` in the root of the new repository and the `docs/` folder next to it.

| File | What it is | Give it to Claude Code when |
| --- | --- | --- |
| `CLAUDE.md` | Standing rules, stack, workflow, definition of done | Always (Claude Code reads it automatically) |
| `docs/01-product-scope.md` | Vision, principles, v1 scope, feature list | Starting the project; any scope question |
| `docs/02-architecture.md` | Tech stack, layers, request paths, repo layout, decisions | Any backend or structural task |
| `docs/03-data-model.md` | Database tables and rules | Migrations, models, content tasks |
| `docs/04-admin-api.md` | API conventions and authentication | Any API or login task |
| `docs/05-admin-ui.md` | React admin structure, UX direction, RTL standards | Any admin screen task |
| `docs/06-extensibility.md` | Modules, hooks, blocks, themes, plugins | Module kernel, blocks, themes, plugins |
| `docs/07-seo-performance-security.md` | Acceptance criteria for SEO, speed, security | SEO, cache, media, hardening tasks |
| `docs/08-dev-standards-and-deployment.md` | Code standards, CI, cPanel and VPS deployment | CI, installer, release, hosting tasks |
| `docs/09-tasks.md` | The 66-task checklist with the recommended Claude model per task | Every session: pick the next task |

Suggested first prompt for Claude Code:

> Read CLAUDE.md and docs/01-product-scope.md and docs/02-architecture.md. Then do task 0.1 from docs/09-tasks.md. Ask me before changing anything that conflicts with the docs.

Switch Claude Code to the model named on each task (`/model`). Have Opus 5.5 review any Sonnet or Haiku pull request that touches login, uploads or data migrations.
