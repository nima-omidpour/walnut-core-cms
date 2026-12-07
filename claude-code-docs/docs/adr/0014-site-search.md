# 0014 Site search

## Context
Task 3.5 asks for Laravel Scout with the database driver and MySQL FULLTEXT, Persian normalisation on both sides and a results page. Entry text is mostly inside the JSON blocks, and Persian is typed in several ways (Arabic letter forms, three digit sets, ZWNJ or not), so searching the stored columns as they are does not work.

## Decision
- **Dependency:** `laravel/scout` (MIT). `SCOUT_DRIVER=database` by default; no extra service.
- **Index column:** `entries.search_text` (MEDIUMTEXT) holds title, summary, the content type's text fields and the text of every block (reusable blocks included), normalised. MySQL and MariaDB have a FULLTEXT index on it. `Entry` is `Searchable` and exposes only this column.
- **Normalisation (`SearchNormalizer`):** the rules of `SlugNormalizer` (Arabic to Persian letters, Latin digits, no diacritics, ZWNJ as a word break, lower case) plus `آ` as `ا`; only letters and digits remain. A word with a ZWNJ is also indexed joined. The query goes through the same rules, which also strips boolean-mode operators and LIKE wildcards (docs/07).
- **Indexing:** a queued `IndexEntryJob` after any save that changes title, summary, content or fields; saving a reusable block queues a re-index of the entries that use one. The migration queues one for existing entries; `php artisan walnut:search-index` rebuilds by hand. The write skips `updated_at` and model events.
- **Querying (`SearchPublishedEntries`):** published, registered, searchable entries in the site's language; every word required; newest first. On MySQL/MariaDB: boolean mode with prefix matching through Scout; words under 3 characters (InnoDB's default token size) are added as LIKE. Elsewhere (SQLite in development), and for queries of only short words: LIKE.

## Consequences
- Search needs the queue worker (cron) to pick up new content; it is minutes behind on shared hosting, never wrong about visibility, which is checked at query time.
- Results are ordered by date, not relevance.
- A host that raised `innodb_ft_min_token_size` above 3 would miss some words; the default is assumed.
- Moving to Meilisearch (task 4.4) means changing the driver, setting `SCOUT_QUEUE=true` and importing; the visibility filters are applied to the Eloquent query and must be revisited then, because an external engine counts results before them.
- The admin's entry list search is unchanged (title, slug, summary).
