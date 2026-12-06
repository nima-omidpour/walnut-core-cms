# 0013 Content library: reusable blocks and page templates

## Context
Task 3.3 asks for two things: a group of blocks that is saved once and used on many pages ("edit once, update everywhere"), and page templates to start new pages from. The owner chose: entries keep a reference to a reusable block; a template is a saved block layout that is copied; one "Library" screen with two tabs; the existing `content.*` permissions.

## Decision
- **Tables:** `reusable_blocks` and `page_templates`, both `id, name (100), content (JSON list of blocks, ADR 0007), created_by (null when the user is deleted), timestamps`. Not tied to a content type.
- **Reusable blocks are referenced.** A new core block type `reusable` (`ReusableBlockType`, category `widgets`) has one field, `ref` (the id). An entry stores `{ type: "reusable", attrs: { ref: 12 } }` and nothing else. When the page renders, the view shows the item's blocks as they are now (`ReusableBlocks::content()`, read once per request).
  - Saving an entry checks that the reference exists (422 on `content.<n>.attrs.ref`).
  - A reusable block may not contain another one, so references never nest or loop (`PrepareLibraryContent`, 422). The renderer also stops at one level, for data changed by hand.
  - Deleting a reusable block that an entry (trashed ones too) still uses is refused with 422 and the number of entries (`DeleteReusableBlock`). Revisions and autosaved copies are not searched; restoring one that points to a deleted block fails the check above, with a clear message.
  - **Freshness:** each save or delete changes `ReusableBlocks::version()` (a cache value), which is part of the rendered-HTML fingerprint (`RenderEntryContent`), and the guests' page cache is flushed (`PageCache::flush()`). So every page that uses it shows the change at once, without touching the entries (their `updated_at` and revisions stay as they are).
- **Page templates are copied.** The admin copies a template's blocks (new block ids) into a new, empty entry; the entry keeps no link to the template. A template may contain `reusable` blocks (they are references too).
- **Content checks:** library content goes through `PrepareEntryContent` like an entry's: block versions, ids and restricted blocks. A user without `content.html` cannot add or change an HTML block in a library item.
- **Permissions (`LibraryPolicy`, both models):** `content.view` lists and reads; `content.create` adds (and is needed for "Save as reusable block" and "Save as template" in the editor); `content.update_any` changes and deletes (a reusable block changes every page that uses it, so an author's own-content rule does not fit). No new permissions.
- **API:** `GET|POST /reusable-blocks`, `PATCH|DELETE /reusable-blocks/{id}`, and the same for `/page-templates`. Items are `LibraryItemData` with their blocks (upgraded to current versions).
- **Admin:** a "Library" menu item and screen (`/admin/library`, two tabs; create, edit in the block editor in a dialog, delete). In the entry editor: the block picker lists saved reusable blocks; a block's toolbar has "Save as reusable block" (the block becomes a reference); the top bar has "Save as template"; a new, empty entry offers "Start from a template". The `reusable` block shows the item's name and a text preview and links to the library. Inside the library, the block editor is given no reusable blocks for a reusable block (no nesting).

## Consequences
- Themes can override the block's view with `blocks/reusable.blade.php`; the default prints the item's rendered blocks.
- Every page that uses a reusable block needs its content rendered again after a change: fine for a few hundred pages, and rendering is cached again right after. A site with thousands of pages using one block would feel it on the first visits.
- The "used in" check scans entries whose content mentions `reusable`; it runs only when deleting.
- The block's text is not in the entry, so search and excerpts do not see it. Revisions of an entry do not include the reusable block's content (they hold the reference).
- A module's blocks work inside reusable blocks like anywhere else.
