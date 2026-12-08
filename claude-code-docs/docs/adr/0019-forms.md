# 0019 Forms and cached pages

## Context
Task 3.4 adds public forms. Guest pages are cached, and docs/07 forbids caching a CSRF token: either pages with forms skip the cache, or the form endpoint takes no token and is protected another way. Contact forms often sit on the home page and in footers, so skipping the cache would mean no cache for most of a small site. Sites with their own design (ADR 0018) also need forms whose fields their theme draws.

## Decision
- **Cached pages, no token.** `POST /forms/{form}` is outside the `web` group: no session, no cookie, no CSRF token. It is guarded by a signed timestamp (`_stamp`, at least 3 seconds old; it does not expire, because it sits in cached pages), a honeypot field, 5 requests a minute and 100 a day per IP, and a refusal of posts whose `Origin` is another site. It only ever creates a message, so a forged post can do nothing a visitor could not. No admin route is exempt from CSRF.
- **Two sources of forms.** Editors design forms in the admin. A module declares one in code with `FormRegistry` (key `module.form`); its fields stay in code, where its theme can rely on their names, and only the name, wording and recipients are editable. Its row is created the first time it is needed.
- **Validation** reads only the declared fields, each with its own type and length. Conditional fields (`only_when`) exist for declared forms only, since only their theme knows how to show and hide them.
- **Messages** keep the labels they were sent with, so changing a form does not rewrite history. They are deleted after `forms.retention_days` (180 by default), with their files.
- **Attachments** pass the media library's upload checks (images are re-encoded), are stored on the private disk under random names, are never attached to emails, and are downloaded only by someone with `forms.view`. Backups include them.
- **Permissions:** `forms.view` reads, searches and exports messages (Admin, Editor); `forms.manage` designs forms and deletes (Admin). The block picker's list of form names also opens to `content.view`.
- **Without JavaScript** a send answers with a themed page (`theme::form`): the thanks, or the form again with the errors. A script asking for JSON gets `{ message, errors }`.

## Consequences
- The signed timestamp and honeypot stop simple bots only. A determined script can fetch a page and wait; the rate limits then bound it. A site that needs more can add a self-hosted challenge later.
- Behind a proxy or CDN, `TRUSTED_PROXIES` must be set, or every visitor shares one rate limit.
- A request larger than the server's `post_max_size` is refused before it is read; the visitor is told the file is too large.
- A form's recipients get what visitors typed by email. Visitor input is never in a header; Reply-To is only a validated email field.
