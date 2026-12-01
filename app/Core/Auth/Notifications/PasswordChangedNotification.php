<?php

declare(strict_types=1);

namespace App\Core\Auth\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Security notification: the account password was changed (docs/07).
 */
final class PasswordChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your password was changed'))
            ->line(__('The password for your account was just changed and all other sessions were signed out.'))
            ->line(__('If you did not do this, reset your password now and contact your site administrator.'));
    }
}
