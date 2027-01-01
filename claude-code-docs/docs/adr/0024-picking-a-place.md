# 0024 Picking a place on a map

## Context
A building project has a position, typed as two numbers copied from a map site, and a street and neighbourhood typed by hand. The owner asked to pick the place on a map in the editor and have the address filled in (2027-01-01). A map needs pictures and an address service, and rule 3 allows no runtime dependency on foreign services.

## Decision
- **A text field may have a map:** `ContentField::text('position', ..., map: VenueMap::class, fills: ['street'])`. The value stays plain text, `37.28080, 49.58320`, so nothing that reads it changes and it can still be typed.
- **The module names the service, not the core.** `MapSource` gives the map's pictures, credit and centre, and what is known about a place. A site without such a field contacts nobody.
- **The map is a help, never needed.** When the pictures or the address do not load, the editor says so and both are typed as before.
- **The address is asked by the server** (`GET /content-types/{type}/fields/{field}/place`), so the admin's `connect-src` stays `'self'` and a key would stay on the server. Only the coordinates and the language are sent.
- **The pictures are loaded by the browser.** Their origin, a plain https host, is added to `img-src` on `/admin` pages only.
- **Leaflet** (BSD-2-Clause) draws the map. It is in a chunk of its own, loaded when the map is opened, so the admin's first load does not grow.

## Consequences
- What the service returns is plain text, cut to the length of a text field, shown in boxes to correct before it is put in the form.
- The address service sees the server's IP address and the picked place; the picture server sees the editor's IP address and the area looked at.
- Free services have rules of use. OpenStreetMap's suit a few editors; a busy site names its own in the module.
