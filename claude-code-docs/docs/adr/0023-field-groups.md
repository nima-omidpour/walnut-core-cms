# 0023 Field groups in the entry editor

## Context
Since task 3.2 every field a content type declares is in the editor's side panel. That suits a type with three or four fields. A building project has more than twenty: the panel, 320 px wide, grew to about 3,700 px, with the one required field a screen down and the featured image three screens down, while the wide middle of the screen was almost empty. The owner asked for the fields in the middle (2026-12-30).

## Decision
- **A type may declare groups:** `groups: [new ContentFieldGroup('Place', ['venue', 'address'])]` on `ContentType`. A group is a label and the names of fields the type declares. A name that is not declared, or that is in two groups, is a bad registration (`InvalidArgumentException`), as for a wrong reference.
- **The editor shows each group as a card** in the writing column, between the title and the text, with two fields to a row and one on a phone. A long text takes the whole row. A list (ADR 0022) keeps its button and dialog. The cards follow the admin's language and direction, not the entry's.
- **Everything else stays in the side panel:** fields in no group, and publishing, language, address, taxonomies, featured image and search engines.
- **Types without groups are unchanged**, so a type with a few fields keeps the calm writing screen.
- After a failed publish the editor goes to the first field with a problem, in the middle first, then in the panel.

## Consequences
- Only the editor changes. Storage, checks, translations, revisions and the public site do not know about groups.
- `GET /content-types` has `groups`, with translated labels.
- The text starts below the cards, so the editor gives it a heading of its own when there are groups.
