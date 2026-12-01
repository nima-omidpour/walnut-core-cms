<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use Illuminate\Auth\Passwords\PasswordBrokerManager;

/**
 * Sends a password reset link if the account exists. The caller always shows the same
 * message, and the email is queued, so the response never reveals whether it exists.
 */
final class SendPasswordResetLink
{
    public function __construct(private readonly PasswordBrokerManager $passwords) {}

    public function handle(string $email): void
    {
        // The status (sent, unknown user, throttled) is deliberately ignored.
        $this->passwords->broker()->sendResetLink(['email' => mb_strtolower(trim($email))]);
    }
}
