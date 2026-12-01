<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Notifications\PasswordChangedNotification;
use App\Core\Auth\Support\AuthActivity;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Resets a password with an emailed token. Tokens expire after 60 minutes and work once.
 * A successful reset ends every session and remember token of the account and emails the
 * owner. The password must already be validated against the password policy.
 */
final class ResetPassword
{
    public function __construct(
        private readonly PasswordBrokerManager $passwords,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @throws ValidationException when the token is invalid, used or expired, or the email is
     *                             unknown (same message for all)
     */
    public function handle(Request $request, string $email, string $token, string $password): void
    {
        $status = $this->passwords->broker()->reset(
            [
                'email' => mb_strtolower(trim($email)),
                'token' => $token,
                'password' => $password,
            ],
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'password_changed_at' => now(),
                ])->save();

                $this->endSessions($user);

                event(new PasswordReset($user));
                $user->notify(new PasswordChangedNotification);
                AuthActivity::log(AuthActivity::PASSWORD_RESET, $user, $request);
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => [__('This password reset link is invalid or has expired.')],
            ]);
        }
    }

    /**
     * Deletes the user's stored sessions. With other session drivers the password-hash check
     * in the auth.session middleware signs them out on their next request instead.
     */
    private function endSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $this->database->table((string) config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
