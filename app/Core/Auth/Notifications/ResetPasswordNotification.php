<?php

declare(strict_types=1);

namespace App\Core\Auth\Notifications;

use App\Core\I18n\Digits;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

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

    /**
     * Written in the account's language (User::preferredLocale), Persian by default.
     *
     * @param  mixed  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $name = trim((string) ($notifiable->name ?? ''));
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject(__('Reset your password'))
            ->greeting($name === '' ? __('Hello!') : __('Hello :name,', ['name' => $name]))
            ->line(__('We received a request to reset the password of your account on :site.', ['site' => (string) config('app.name')]))
            ->action(__('Choose a new password'), $this->resetUrl($notifiable))
            ->line(__('This link works for :minutes minutes and only once.', ['minutes' => Digits::forLocale($minutes)]))
            ->line(__('If you did not ask for this, ignore this email: your password stays as it is.'));
    }

    protected function resetUrl($notifiable): string
    {
        return rtrim((string) config('app.url'), '/').'/admin/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
