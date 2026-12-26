# 0020 Multilingual content

## Context
Version 1 was planned for one language per site, with multilingual content as a later task (4.1). The first client's site needs Persian, Arabic and English, so the owner moved the task into v1 (2026-12-26). A site that uses one language must not notice the feature, addresses that search engines already know must not change, and everything must keep working on shared hosting: cached guest pages, no JavaScript, cached routes.

## Decision
- **One main language, the others added to it.** The main language is `APP_LOCALE` (`walnut.main_locale`); its addresses have no prefix, as before. Persian, Arabic and English are supported (`Locale`). Each additional language is switched on in the settings (group `languages`) and lives under its code: `/ar/...`, `/en/...`. All are off by default.
- **Routes are registered for every language, on or off** (`SiteRoutes::localized`), because the route cache cannot follow a setting. The `site.locale` middleware sets the language, and answers 404 for one that is off.
- **A translation is an entry of its own.** Entries that translate each other share a `translation_key`, one per language. Each has its own title, slug, content, status, SEO fields and revisions, so an unfinished translation never holds back the original. "Add translation" makes a draft with a copy of the content to write over. The alternative, translated columns or JSON inside one entry, would have touched the editor, autosave, revisions, search and every query.
- **A term stays one row** with its name, slug and description per language in `term_translations`. An entry and its translations share the same terms, and a term without a translation shows its main-language texts.
- **A menu belongs to a language**, and a theme location holds one menu per language.
- **No fallback to another language.** A page without a translation is a 404 in that language. The language switcher links to that language's home page instead.
- **The front page is chosen once**, in the main language; other languages show its translation, or their latest posts while there is none.
- **hreflang** is printed only for published translations, with `x-default` for the main language, and only when the page's canonical is its own address.
- **Arabic slugs keep Arabic letters.** The Persian rule (ي → ی, ك → ک, ة → ه) would misspell Arabic words, so in Arabic content it is reversed for yeh and kaf and not applied to the rest.
- **Site-wide texts** (site name, tagline, address, home page description) have one setting per language; a theme setting `<key>_<language>` wins on pages in that language. An empty one falls back to the main language.

## Consequences
- `ar`, `en` and `fa` can no longer be page slugs. A page that already has one of the first two (or the prefix of any additional language) is hidden by the language's routes, so its slug must be changed.
- Changing `APP_LOCALE` on a site with content moves every address. It is set once, at installation.
- Module and theme code that builds an address must use `SiteUrl`, `SiteRoutes::name()` or `$theme->url()`; a plain `url('/blog')` always leads to the main language. A query that selects columns to build an entry's address must include `locale`.
- Changing a term's translated slug does not make a redirect. Changing an entry's slug does, in every language.
- A form has one language. A site makes one form per language and puts each on its own page.
- The admin itself stays in Persian and English.
- Adding a language means a `Locale` case, a `lang/<code>.json` file and its slug rules.
