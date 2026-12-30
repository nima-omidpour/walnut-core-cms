# 0022 List fields for content types

## Context
ADR 0012 left repeater and relation fields out of content types. A site now needs them: an entry that describes a building should hold its kinds of units and every single unit, with a status an editor changes often. Until now the only way was a block with a list, which an editor has to find in the block picker, edits as a long column of forms, and which is matched by content when it is translated. The owner asked for a fixed part of the form (2026-12-30).

## Decision
- **Two new field types.** `ContentField::list()` holds rows with fields of their own (every type but another list). `ContentField::reference()` chooses one row of a list of the same entry; it works beside the list or inside the rows of another one.
- **Rows live in `entries.fields`**, as a JSON list of `{ "id": "…", …values }`. No new table: rows are saved, autosaved, restored and exported with their entry. A list holds 50 rows by default and never more than 1000. Data that must be searched or sorted across entries still needs a table of its module's own.
- **Every row has an `id` that never changes.** The editor makes it; the server gives one to a row without it or with a repeated one. References store the id, not the name, so renaming or translating a row breaks nothing. A reference to a row that is gone is dropped when the entry is saved.
- **Checked like other fields.** `PrepareEntryFields` checks each value by its type and reports problems under `fields.<list>` with the row's number. Required row fields only block publishing and scheduling.
- **Translations match rows by id** (ADR 0021), so a changed number or choice reaches every language right after the save. A new row without words to translate is copied at once; one with words waits for its translation. The source's order is followed, rows only a translation has are kept, and a row the translator removed is not brought back.
- **Many rows at once.** A list may name a number field and a text field (`ListNumbering`). The editor then offers "Add many": a range, how many for each, and the values they share. The numbers are made in the browser and checked by the server like typed ones.
- **In the admin** each list is a section of the side panel, above "Details", that opens a table in a dialog.

## Consequences
- The public "details" of an entry (`$fields`) leave lists and references out: a type's own template reads them from `$entry->fields`.
- Text in rows is found by the site search.
- Changing one row saves the whole entry, so two people cannot edit different rows at the same time; the second gets the usual conflict message.
- Code that walks `entries.fields` by type (such as an export of media ids) must look inside lists.
