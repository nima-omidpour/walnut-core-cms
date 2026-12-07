<?php

declare(strict_types=1);

namespace App\Core\Auth\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Password reset email. Queued, so the "forgot password" response takes the same time
 * whether or not the account exists.
 *
 * The link is built from APP_URL, never from the request's Host header (docs/07), so a forged
 * Host cannot send the token to another site, even with the sync queue or outside production
 * (where TrustHosts is off).
 */
final class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    protected function resetUrl($notifiable): string
    {
        return rtrim((string) config('app.url'), '/').'/admin/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
