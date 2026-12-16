<?php

declare(strict_types=1);

namespace App\Core\Auth\Notifications;

use App\Core\I18n\Digits;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Security notification: repeated failed logins put the account into a temporary cooldown.
 */
final class LoginCooldownNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $failures,
        public readonly int $cooldownMinutes,
        public readonly ?string $ip,
    ) {}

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
            ->subject(__('Repeated failed sign-in attempts'))
            ->line(__('There were :count failed attempts to sign in to your account (last from IP :ip).', [
                'count' => Digits::forLocale($this->failures),
                'ip' => $this->ip ?? '-',
            ]))
            ->line(__('Sign-in is paused for :minutes minutes. Your account is not locked.', [
                'minutes' => Digits::forLocale($this->cooldownMinutes),
            ]))
            ->line(__('If this was not you, consider changing your password.'));
    }
}
