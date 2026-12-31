# 05 React admin panel

The admin is a TypeScript React SPA, right-to-left by default, organised by feature module, with server data managed only through TanStack Query. Its components follow the shadcn/ui style (Radix + Tailwind). The shadcn-admin template (https://github.com/satnaing/shadcn-admin, MIT) was the starting idea; the shell and components were written for this project instead (tasks 0.11 and 0.12), and the approved designs below are the visual reference.

## Frontend structure
```
resources/admin/src/
  app/            # router, providers (Query, i18n, Direction, Theme), layout, auth guard
  lib/api/        # axios client (XSRF, 401/419 handling), query keys, error mapping
  types/generated.ts   # generated from PHP Data classes, never edited by hand
  components/     # design system: shadcn/ui wrappers, DataTable, FormField, MediaPicker, JalaliDatePicker, SlugInput, SeoPanel
  modules/
    content/      # list, editor, revisions
    media/        # library, uploader, cropper
    navigation/   # menu builder
    forms/ users/ seo/ settings/ appearance/ system/
  locales/fa/ locales/en/
```

## UX direction
1. **Calm and content-first:** neutral palette, one accent colour, Vazirmatn font, plenty of white space. Editors spend hours here.
2. **Collapsible sidebar** grouped by job (Content: posts, pages, categories and tags, library, media; Site appearance: menus, theme; Management: redirects, users, roles, settings), plus a Ctrl+K command search to jump anywhere.
3. **The same layout on every list screen:** filters on top, table, bulk actions, status tabs (Published, Draft, Scheduled).
4. **Distraction-free editor:** content in the centre; status, publish date, slug, terms, featured image and SEO in a side panel; autosave every 30 seconds with a clear "Saved" indicator.
4a. **Categories and tags** (`/terms`, needs `content.terms` in the menu; read-only with `content.view`): one tab per taxonomy; terms as a nested list. Rows move by dragging the handle (sideways drag nests or un-nests, kept to what the rows around allow) or with the up, down, indent and outdent buttons, which work from the keyboard; every move saves the whole order at once. A term dialog edits name, slug, description, parent and SEO (title, description, canonical, robots). Built-in taxonomies can only be renamed.
5. **Action-focused dashboard:** recent drafts, scheduled posts, 404s to fix, site health warnings. No vanity charts.
6. **RTL and Jalali dates everywhere**, dark mode, full keyboard use.

## Approved designs (task 0.17)
The five key screens (dashboard, posts list, editor, media library, settings; light and dark) were approved as clickable mockups: https://claude.ai/artifact/RXpC65qg3e6xTbNjCry3CD (private to the owner). Screenshots are kept locally in `claude-code-docs/Design-png/`, which is git-ignored. The rules below are the source of truth; build every screen to match them:

**Colour.** Zinc neutrals with one teal accent; everything else is neutral or a status colour.

| Token | Light | Dark |
| --- | --- | --- |
| Page background | `#f7f7f8` | `#0c0c0e` |
| Surface (cards, sidebar, top bar) | `#ffffff` | `#161618` |
| Sunken (inputs, chips, search box) | `#f1f1f3` | `#1e1e22` |
| Border | `#e4e4e7` | `#2c2c31` |
| Text / secondary / muted | `#18181b` / `#3f3f46` / `#62626b` | `#fafafa` / `#d4d4d8` / `#a1a1aa` |
| Accent (primary button, focus ring) | `#0f766e`, text `#ffffff` | `#2dd4bf`, text `#042f2e` |
| Accent text (links, active item) | `#115e59` | `#5eead4` |
| Active item and selection background | `#e3f5f2` | `#12302c` |
| Danger | `#b91c1c` | `#f87171` |

Status badges: published teal, draft neutral, waiting for review amber, scheduled blue. Colours that must be told apart also differ in lightness. All text meets WCAG AA in both themes.

**Type and spacing.** Vazirmatn; body 14 px with line height 1.7; page title 24 px bold; card title 16 px semibold; small labels 12–13 px muted. Page padding 28 px, content max width 1180 px, cards 14 px radius with a 1 px border, controls 10 px radius. Every button, link row and input is at least 44 px tall; focus ring 2 px accent.

**Shell.**
- Sidebar (232–264 px, on the start side): brand mark, site name and "view site" link; the dashboard link, then the user's pinned items (up to five, pinned with a button on any item of an expandable group, kept in the browser per user), then the three groups as menu buttons with a line icon and a chevron, their items sliding open underneath (one group open at a time; the group of the current screen opens itself; a group with a single item shows as a plain link; no animation with reduced motion); the active item in accent text on the active background; the signed-in user card (name, role, link to the profile) at the bottom. On narrow screens it stacks above the content.
- Top bar: a search button showing `Ctrl K` that opens the command palette, then (end side) the light/dark toggle and "view site".
- Command palette (Ctrl+K or the search button): one input, results grouped as Actions, Go to and recent or matching content; arrows and Enter to choose, Esc to close; it only offers destinations the user has permission for.

**Page header.** Title, one-line description under it, and the primary action (accent button) on the end side. Secondary actions are outline buttons next to it.

**List screens (one layout for all).** Page header; status tabs with counts; a filter row (search plus selects); a bulk-action bar that appears only while rows are selected (count, actions, "clear selection"); the table (checkbox, title linking to the editor with the slug under it, status badge, sortable columns with an arrow, a "more" button per row); under it the total, rows per page and pagination. On a site with several languages, the lists of posts, pages and custom content types open on the main language only, so an entry is not repeated once per translation (task 4.10). The language select shows another language or all of them; the language column appears only for "all". The choice is kept in the address (`filter.locale`, `all` for every language), and "clear filters" goes back to the main language. Dashboard links to drafts and pending entries open the list with all languages, because their counts cover all of them. A main-language row whose translations are outdated (ADR 0021) says so beside its status and names the languages (task 4.11). In the editor, saving or publishing an outdated translation asks "Is this translation up to date now?" (task 4.12): yes removes the mark, no keeps it. A draft saves itself, so there the question comes when the person leaves the editor, once per round of changes; Esc stays in the editor.

**Editor.** No admin sidebar. Top bar: back to the list, status chip and "Saved hh:mm", theme toggle, preview, a button that shows or hides the side panel, and "Publish…". Writing column centred at 720 px with 18 px body text; a `+` button and the hint "type / for blocks" add blocks; word count and reading time under the content. Side panel (300–340 px, end side): publish (status, visibility, Jalali date and time in Tehran), URL slug with the full address, categories and tags, featured image, search engines and sharing, and "move to trash" at the bottom. Built in task 1.8 at `/admin/entries/{id}` and `/admin/entries/new?type=post|page` (or any registered type): autosave every 30 s (drafts into the entry, published and scheduled entries into the user's own copy, offered for restore on the next visit), a conflict message on 409 that stops saving, an unsaved-changes guard, a "Revisions" button (task 3.1) that opens a dialog with the saved versions and a side-by-side compare of the chosen one with the current version (title, excerpt, terms, SEO fields and every block, matched by block id; changed blocks, and blocks present on one side only, are marked in words as well as colour) and "Restore this version", and preview in a new tab through a signed link. The featured image is a media id in `fields.featured_image`; it is chosen with the MediaPicker.

**Library** (task 3.3, ADR 0013; `/admin/library`, "Daily work", needs `content.view`). Two tabs, "Reusable blocks" and "Page templates": a list (name, a text preview, who and when), with "New", edit and delete for users with `content.create` and `content.update_any`. Edit opens a dialog with the name and the block editor; a reusable block's dialog offers no reusable blocks (they do not nest). In the entry editor, the block picker has a "Reusable blocks" group, each block's toolbar has "Save as reusable block" (the block is replaced by a reference), the top bar has "Save as template", and a new empty entry shows "Start from a template" (the blocks are copied in).

**Custom content types** (task 3.2, ADR 0012). The admin reads `GET /content-types` once after sign-in. Each type a module registered gets a menu item after Pages (its own label and icon), a list at `/admin/content/{type}` (the shared list layout, "New {type}" button) and a "Needs your action" line on the dashboard for pending entries. The editor is the same; its side panel adds a "Details" section with one control per declared field (text, multi-line text, number with Persian digits, yes/no checkbox, select with a "—" choice, URL left to right, Jalali date, image from the MediaPicker; required ones marked with `*`), a section of its own above it for each list field (ADR 0022: the number of rows and a button that opens them as a table in a dialog, with "Add row", for a numbered list "Add many", and "Undo" for removed rows until the dialog closes), a template select when the type offers templates, and only the taxonomies the type uses. A type may put fields in groups (ADR 0023): each group is then a titled card in the writing column, between the title and the text, with two fields to a row (one on a phone), and only its other fields stay in the side panel. A type without a summary or featured image hides those fields. Required fields are checked by the server when publishing; its error shows under the field. The "Search engines and sharing" section (task 1.16) shows a Google-style preview (address, title, description, as the public page prints them), then the summary, SEO title and description with character counters (about 60 and 160), canonical URL, robots (with a note when the page is `noindex`) and an optional sharing image.

**Media library.** Page header with the file count and storage used; a drop zone that is always visible and states allowed types and the size limit; search, type and month filters; grid or list toggle. A file being uploaded shows its progress, then "creating sizes…" while the queued conversion runs. The details panel (end side) shows the preview, metadata, where the file is used, alt text first with a hint, the file URL with a copy button, save, and "delete permanently". Built in task 1.12 at `/admin/media`: the folder tree (all files, top level, nested folders) sits on the start side and its choice is a URL filter like the others, so uploads go into the folder being viewed; files upload two at a time through the chunked endpoints with retries, and the grid refreshes itself while sizes are created. Crop (images, needs `media.upload`) works in the browser and saves the result as a new file in the same folder through the normal upload checks; the original never changes. "Where the file is used" is not shown yet: nothing records usage until a later task adds it. The grid or list choice is remembered in the browser.

**Redirects** (`/admin/redirects`, "Management", needs `redirects.manage`; built in task 1.17). Two tabs with their own addresses. Redirects: a table (from, to, permanent or temporary, visits, last visit) with search, a 301/302 tab row, edit, delete and bulk delete; "New redirect" opens a dialog (from, to, type) whose errors come from the server (duplicate, loop, chain); "Import CSV" uploads a file and lists the skipped lines and why. 404 log (`/admin/redirects/not-found`): addresses that showed "page not found", most visited first, with "Create redirect" (the dialog with the address filled in; saving takes it off the log), remove, and "Clear log". Paths show left to right.

**Theme** (`/admin/appearance`, "Site appearance", needs `themes.manage`; built in task 3.8). Cards for the themes on the server (active one marked, child themes named, broken ones with their problems), then a form with the active theme's settings: colour pickers with the hex value and "default", selects, text and checkboxes. A "view site" button opens the public site.

**Menus** (`/admin/menus`, "Site appearance", needs `menus.manage`; built in task 1.13). A card lists the active theme's menu locations, each with a select of the menu it shows. Below it, one menu at a time: pick the menu, "name and location", delete. The start-side panel adds pages and posts (search, tick, add; needs `content.view`) and custom links (URL through the scheme allow-list, text); new links go to the end at the top level. The structure on the end side is a nested list moved by drag (sideways nests, at most three levels) or by the up, down, indent and outdent buttons; each link can be edited (text, URL, open in a new tab) or removed with what is under it. Links to entries that are not published are marked "not shown on the site". Nothing is saved until "Save menu", which sends the whole menu; leaving or switching menus with unsaved changes asks first.

**MediaPicker.** The same library in a dialog (local state, so the screen behind it keeps its URL): folders, filters (images by default), upload with the new file chosen at once, single or multiple choice. The editor passes it to blocks and the featured image as their media source; previews of files already in an entry load once by id.

**Settings.** A section menu (General, Reading, Writing, URLs, Media, Email and SMS, Security, Backups) beside the form. Each section is a card with a title and a one-line explanation. Calendar and digit choices show a live example. A save bar ("unsaved changes", discard, save) appears only when something changed.

**General settings** (`/admin/settings`, "Management"; built in task 1.14). The sections, General first, come from the groups the user may view (General, Reading, Maintenance mode, Header and footer scripts, which only Admin sees). The fields come from the server's settings registry: each field's type and its widget (text, email, phone, URL, textarea, code, number, select, switch, media) decide how it is drawn. The logo and favicon use the media picker. Search engines (task 1.16) holds the home page description, a default sharing image, whether the site is an organization or a person, and (task 1.18) the text of robots.txt. A select without `nullable` offers no "none" choice. Reading (task 1.15) picks the home page from a select of pages ("Latest posts" when none) and sets posts per page. Secret fields are write-only: an empty box keeps the stored value. Header and footer scripts save only after password confirmation, and every change is logged. The public site enforces maintenance mode, prints the scripts, logo and favicon (task 1.15). The editor's address preview follows the public URLs: `/{slug}` for pages, `/blog/{slug}` for posts.

**Dashboard.** Greeting with today's Jalali date and how many things are waiting; quick actions (new post, new page, one for each content type that asks for it with `quickCreate`, upload media); cards for continuing drafts, items that need the user, scheduled posts, site health, and a quick draft. No traffic charts. Modules add cards through the dashboard widget registry: a PHP class implementing `AppCoreDashboardDashboardWidget` (key, permission, column, data) registered with `DashboardWidgets::register()`, and a React component registered under the same key with `registerDashboardWidget()` (`features/dashboard/registry.ts`). The Ctrl+K palette also searches entries, pages and media (two letters or more, five results each, only for users with `content.view` or `media.view`).

The mockups load Vazirmatn from Google Fonts only to render; the admin itself self-hosts it.

## System screen (task 3.10)
`/admin/system` (`system.view`): server and site checks with a fix hint under each warning, "Clear cache" (`system.cache`) and, with `system.logs`, a log viewer that loads on request after a password confirmation and prints plain left-to-right text.

## Forms screens (task 3.4)

`/forms` lists forms with their new messages. The designer (`/forms/new`, `/forms/{id}`) is a list of collapsible field cards moved with up and down buttons, then the recipients and wording; a module's form shows its fields read-only. `/forms/{id}/messages` is a server table with search, a message dialog, bulk actions and CSV download. The `form` block only picks a form.

## Standards
- One pattern per screen type. List screens use the shared `DataTable` (server-side filter, sort, paginate, bulk actions, filters in the URL). Edit screens use React Hook Form + Zod with server errors mapped back to fields.
- Editor screen: block editor in the centre, SEO panel with Google preview, unsaved-changes guard, preview in a new tab.
- Screens that are edited in place (entries, menus, settings, theme settings, forms) use `UnsavedChangesGuard`: leaving with unsaved changes asks first, and so does switching to another section or menu.
- Every save says so in a toast. An unknown address and a screen that cannot be opened have their own screens (`StatusScreen`), in the interface language.
- RTL and Persian: `dir="rtl"` on `<html>` for Persian; Tailwind logical utilities only (`ms-`, `pe-`, `start-`), no `left`/`right`; Vazirmatn self-hosted; numbers displayed with Persian digits but inputs accept both. A number passed to `t()` gets the digits of the language by itself (the formatter in `i18n/index.ts`); a grouped number (`۱٬۲۳۴`) still goes through `formatNumber`, and a file size through `formatBytes` (`lib/bytes.ts`). A path, `.env` or a bare `https://` inside a Persian text needs a left-to-right mark (U+200E) beside its punctuation.
- Stored codes are never shown as they are (task 2.8): the four system roles and the core permissions have texts (`roles.names`, `permissions.names`; `features/roles/labels.ts`), the stored role name stays beside the text on the roles screen, and the activity log puts statuses, types, languages, dates, roles and settings into words (`features/activity/labels.ts`). A permission of a module without a text shows its name.
- One Persian word for one thing: «پوسته» theme, «قالب» page template, «ماژول» module, «افزونه» PHP extension, «پیوند» link, «نشانی» address, «گذرواژه» password, «فایل», «تصویر», «جستجو», «لوگو».
- Permissions: a `<Can permission="content.publish">` component and route guards driven by `/me`.
- Performance: route-level code splitting; the editor bundle loads only on edit screens; the toast library loads with the first toast. The initial load (entry JS and CSS, gzipped, without the font) must stay within 250 KB: `npm run budget` after a build, run in CI and in the release build. A list screen that can open the block editor (the content library) loads it with `lazy()`.
- Accessibility: keyboard-usable menus and dialogs (Radix), visible focus, labels on every input; WCAG 2.1 AA target.
  - A "skip to content" link is the first Tab stop; changing screen moves focus to the main area.
  - Every screen names the browser tab: `PageHeader` does it, other screens call `useDocumentTitle()`.
  - Toasts are repeated in a live region (the toast library announces nothing).
  - Closing a dialog gives focus back to what opened it, or to the main area when that is gone or another screen opened. `DialogContent` does it; a dialog built on the Radix parts uses `useReturnFocus()` (`components/ui/return-focus.tsx`). A choice in a `PopoverContent` may move focus itself, such as to a new block's first field. A part of a screen that replaces its own button uses `useFocusOnMount()`.
  - A list says in a live region how many items it has after a filter, sort or page change, and how many are selected. A row's checkbox is described by the row's first cell.
  - Tab lists are one Tab stop; arrows (in the reading direction), Home and End move between the tabs (`onTabListKeyDown`).
  - Every pop-up has a name (`aria-label` on `PopoverContent`). A page has one `<main>`; screens outside the layout bring their own.
  - Every screen fits a 320 px wide window without sideways scrolling (tables scroll inside their own box).
  - Control borders use `--input` (3:1 against the page); dividers and cards use `--border`.
- Extensibility: modules register routes, sidebar items, dashboard widgets and editor blocks through a small registry (`registerAdminModule({...})`).
- No foreign runtime calls: no Google Fonts, CDNs or analytics in the admin bundle.
