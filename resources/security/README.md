# Security data files

## common-passwords.txt

Passwords that are refused even though they meet the length rule (see `App\Core\Auth\Rules\PasswordPolicy`).

- **Source:** SecLists, `Passwords/Common-Credentials/xato-net-10-million-passwords-100000.txt` (https://github.com/danielmiessler/SecLists), MIT licence, copyright Daniel Miessler and contributors.
- **Processing:** only entries of 12 or more printable ASCII characters are kept (shorter passwords already fail the 12-character minimum), lower-cased, de-duplicated and sorted.
- Matching is case-insensitive. Add site-specific entries at the end, one per line, lower-case.

This file is bundled so the check works offline. Never replace it with an online lookup such as `Password::uncompromised()` (docs/07, hard rule 3).
