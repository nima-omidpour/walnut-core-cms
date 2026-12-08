# Plan: editable module forms

Status: approved by the owner on 2026-12-08, not started. Build when there is time.

## Goal

A module's form (`FormRegistry`) has fixed fields today (ADR 0019). Editors should be able to add, remove, reorder and rename them and change dropdown choices, and the site should keep its own design. The module's declared fields become the starting list.

## Rules

- **Locked fields** are ones the theme or its scripts depend on. Editors may change their label, placeholder, help, width and order. Name, type, required, choices and condition always come from code, and they cannot be removed.
- **Untouched forms** follow the code, so a module update still changes them. Once an editor saves the fields, the stored list wins. A locked field the module adds later is appended.
- **Reset:** a button returns a form to the module's fields.
- **Required fields:** a module can forbid making unlocked fields required (see "closing strip" below).
- **Conditions:** an editor may put a field on a path only if the module declares that path ("shown when: always / job / contractor / landowner"). Admin-built forms stay without conditions.
- `locked` is never accepted from the request.

## Core

- `FormFieldData`: add `locked`. `RegisteredForm`: add a switch for "only locked fields may be required".
- `Form::definitionFields()`: merge the stored and declared fields by the rules above. Find a way to tell "edited" from the copy that is stored when the row is first made.
- `SaveForm` and `SaveFormRequest`: accept fields and conditions for module forms, enforce the locked rules, add reset.
- Refuse field names that break scripts (`action`, `method`, `submit`, `reset`) if the designer can produce them.
- Check that saving fields clears the page cache.
- Admin (`FieldsDesigner`, `FormEditorPage`): editable for module forms, lock marks, "shown when", reset button. Replace the «تغییر نمی‌کند» note.
- `php artisan typescript:transform`; update ADR 0019, `docs/04`, `docs/05`, the module guide and the Persian user guide.

## Golden (golden-v2)

| Form | Locked fields |
| --- | --- |
| `golden.consultation` | `phone` |
| `golden.cooperation` | `type`, `phone`, `job` (list comes from job openings), `vendor_field` (choices come from the page block) |

- Draw inputs from the field list with one partial, for every field type, in the design's style. `type` is drawn by the paths block, so skip it.
- Keep consecutive fields of one path in a `fieldset[data-path]`, so path switching still works.
- Keep the layout: name and phone side by side; address, area and deed as 2:1:1.
- **Closing strip:** it sends only a phone number to the consultation form. So unlocked fields on that form must never be required.
- Scripts: check the Iranian mobile format only on `phone` (not on any other phone field an editor adds). Handle more than one file field, and take the size warning from the field's limit instead of the fixed 10 MB.
- Rebuild assets and raise the theme version.

## Done when

- Adding, renaming, removing and reordering a field in the admin shows on the site, in the design's style, and arrives in the messages.
- A new job opening still appears in the list after the form has been edited.
- The home box, closing strip and cooperation form send with and without JavaScript.
- `composer lint`, `composer analyse`, `npm run lint`, `npm run typecheck` pass in both repositories.
