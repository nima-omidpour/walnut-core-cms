# 0021 Automatic translation

## Context
On a site with several languages (ADR 0020) the owner often writes only one of them. Copying each entry, translating it by hand and noticing later which translations fell behind is work that does not get done. The owner asked for translation by an AI service, to be switched on once a key is bought (2026-12-26). The CMS must keep working without any foreign service, and nothing unchecked may reach visitors.

## Decision
- **Optional, off by default.** A settings group `translation` holds the address, key and model of a service. Without it the site and the admin miss nothing but the translate buttons. This is the one place where the core may call an outside service, only when an editor asks for it, and never while a visitor waits.
- **One protocol, no vendor.** Any service that speaks the OpenAI chat format (`POST {address}/chat/completions`) works: Iranian resellers, OpenRouter, a self-hosted model behind HTTPS. Only `model` and `messages` are sent, since services differ in the rest. No SDK is added. A module can bind its own `App\Core\Translation\Contracts\Translator`.
- **The main language is the source**, always. Other languages are never translated from each other.
- **Three-way merge.** `translation_states.snapshot` keeps the main-language texts a translation was last matched with. Comparing it with the source now shows what changed, so only changed texts are translated and a translator's own wording, order and extra blocks stay. Blocks are matched by id, list items by content and then by place.
- **Values follow by themselves.** Numbers, pictures, choices, terms and links that change in the source are copied to the translations right after the save, without the service. Unfinished work on an unpublished source never reaches a published translation.
- **"Needs update" works without a service.** It is set when a source text changes, and removed by an automatic translation or by a person who says the translation is up to date. A save by hand does not remove it, since fixing a typo proves nothing; the editor asks after the save instead (task 4.12).
- **Nothing is published automatically.** A draft gets the text as a draft. A published or scheduled translation stays as it is, and the text becomes the requester's autosaved copy, which the editor already offers to restore, check and save.
- **Short jobs.** The queue worker of shared hosting lives under a minute, so a job starts no request after 25 seconds and queues its own continuation. Each translated text is remembered for a week, so nothing is paid for twice.
- **Formatting is not trusted to the service.** Rich text is sent with numbered tags; marks and links come back from the original by number. An answer with a missing or unknown tag is refused, and the text is then translated piece by piece.

## Security
- The key is a secret setting: encrypted, never returned, never logged. Changing the address without entering a key forgets the stored key, so nobody can have it sent elsewhere.
- Requests go through `SafeFetcher::postJson()`: HTTPS on port 443, public addresses only, no redirects, 45-second timeout, 1 MB answer.
- Answers are plain text for existing fields and pass the same checks as an editor's save. Raw HTML blocks are never sent or translated; a changed one is copied only when the requester may write HTML.
- Only the texts of the entry, the site description and the word list are sent. No user data, no form submissions.

## Consequences
- Texts of unpublished entries reach the service when someone translates them. The settings page says so.
- Terms, menus, forms and site-wide settings are still translated by hand.
- A field whose text must not be translated needs a pattern, or it is treated as text.
- Quality depends on the model. The word list per language keeps names the same.
