<?php

declare(strict_types=1);

namespace App\Core\Auth\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Security notification: the account's two-factor settings changed, or a recovery code was used
 * to sign in (docs/07). Never contains a code or the secret.
 */
final class TwoFactorChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const ENABLED = 'enabled';

    public const DISABLED = 'disabled';

    /** Turned off by an administrator (lost phone and recovery codes). */
    public const RESET = 'reset';

    public const RECOVERY_CODES = 'recovery_codes';

    public const RECOVERY_CODE_USED = 'recovery_code_used';

    public function __construct(
        public readonly string $change,
        public readonly ?int $codesLeft = null,
        public readonly ?string $ip = null,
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
        $message = new MailMessage;

        match ($this->change) {
            self::ENABLED => $message
                ->subject(__('Two-factor authentication is on'))
                ->line(__('Two-factor authentication was turned on for your account. Signing in now also needs a code from your authenticator app.')),
            self::DISABLED => $message
                ->subject(__('Two-factor authentication is off'))
                ->line(__('Two-factor authentication was turned off for your account.')),
            self::RESET => $message
                ->subject(__('Two-factor authentication is off'))
                ->line(__('An administrator turned off two-factor authentication for your account. Set it up again from your profile.')),
            self::RECOVERY_CODES => $message
                ->subject(__('New two-factor recovery codes'))
                ->line(__('New recovery codes were made for your account. The old ones no longer work.')),
            default => $message
                ->subject(__('A recovery code was used'))
                ->line(__('A recovery code was used to sign in to your account (IP :ip). Recovery codes left: :count.', [
                    'ip' => $this->ip ?? '-',
                    'count' => $this->codesLeft ?? 0,
                ])),
        };

        return $message->line(__('If you did not do this, change your password now and contact your site administrator.'));
    }
}
