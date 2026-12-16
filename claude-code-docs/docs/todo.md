# To do

Problems found outside the milestone tasks in `09-tasks.md`, for example while deploying a site. Each item says where it was seen and where to start. Remove an item when it is fixed (mention it in the fix's commit).

## Open

### Mail from the site lands in Spam
- **Seen:** 2026-12-15, goldencg.net: the reset email arrived in Gmail's Spam folder.
- **What to check (host DNS, not code):** the sending domain's SPF, DKIM and DMARC records (DirectAdmin → Email Accounts / DNS Management, or the host's "Email deliverability" page), and that `MAIL_FROM_ADDRESS` is an address on the same domain (`no-reply@goldencg.net`). The reset email is the first mail the site sends, so a new domain with no sending history is also a normal reason.
- **Done when:** a reset email from the live site reaches the Gmail inbox, and `13-installation-and-production.md` says how to set up SPF, DKIM and DMARC on DirectAdmin.
