# To do

Problems found outside the milestone tasks in `09-tasks.md`, for example while deploying a site. Each item says where it was seen and where to start. Remove an item when it is fixed (mention it in the fix's commit).

## Open

### The password reset email is in English
- **Seen:** 2026-12-15, goldencg.net, after the forgot-password screen went live. The email arrives with «Hello!», «You are receiving this email because we received a password reset request for your account.», the button «Reset Password», «This password reset link will expire in 60 minutes.», «If you did not request a password reset, no further action is required.», «Regards,» and the fallback line about the button.
- **Likely cause:** `app/Core/Auth/Notifications/ResetPasswordNotification.php` extends Laravel's `ResetPassword` and only overrides `resetUrl()`, so the text comes from Laravel's built-in English `toMail()`. The site name at the end («گروه ساختمانی گلدن») is already Persian, so the mail layout works.
- **Done when:** the whole email is Persian (subject, greeting, body, button, expiry line with Persian digits, "if you did not request this" line, and the fallback-link line), written as translation strings in `lang/fa.json` like the other notifications, and in English when the account's language is English. The link, the queueing and the "same time for every address" behaviour stay as they are. Check the other mails in `app/Core/Auth/Notifications/` (`PasswordChangedNotification`, `LoginCooldownNotification`, `TwoFactorChangedNotification`) read well in Persian too, and that the layout is right-to-left.

### Mail from the site lands in Spam
- **Seen:** 2026-12-15, goldencg.net: the reset email arrived in Gmail's Spam folder.
- **What to check (host DNS, not code):** the sending domain's SPF, DKIM and DMARC records (DirectAdmin → Email Accounts / DNS Management, or the host's "Email deliverability" page), and that `MAIL_FROM_ADDRESS` is an address on the same domain (`no-reply@goldencg.net`). The reset email is the first mail the site sends, so a new domain with no sending history is also a normal reason.
- **Done when:** a reset email from the live site reaches the Gmail inbox, and `13-installation-and-production.md` says how to set up SPF, DKIM and DMARC on DirectAdmin.
