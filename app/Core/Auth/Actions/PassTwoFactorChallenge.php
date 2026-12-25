<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Exceptions\TooManyLoginAttempts;
use App\Core\Auth\Notifications\LoginCooldownNotification;
use App\Core\Auth\Notifications\TwoFactorChangedNotification;
use App\Core\Auth\Support\AttemptThrottle;
use App\Core\Auth\Support\AuthActivity;
use App\Core\Auth\Support\TrustedDevices;
use App\Core\Auth\Support\TwoFactorAuthenticator;
use App\Core\Auth\Support\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The second step of a sign-in with two-factor on (task 3.6, ADR 0015): a code from the
 * authenticator app, or one of the recovery codes, finishes the challenge LogIn started.
 *
 * - Attempts are throttled like logins (per IP and per account, then a cooldown with an email).
 * - Wrong app codes are also counted over 24 hours, whatever succeeds in between: past that limit
 *   the cooldown is hours long, so six digits cannot be guessed slowly by someone who has the
 *   password. Recovery codes are too long to guess and have limits of their own, so they still
 *   let the owner in then.
 * - A code is accepted once only; a recovery code works once and is then removed.
 * - "Trust this device" sets the signed 30-day cookie (TrustedDevices).
 *
 * @phpstan-import-type ThrottleKeys from AttemptThrottle
 */
final class PassTwoFactorChallenge
{
    public function __construct(
        private readonly AttemptThrottle $throttle,
        private readonly TwoFactorAuthenticator $twoFactor,
        private readonly TrustedDevices $trustedDevices,
        private readonly CompleteLogin $completeLogin,
    ) {}

    /**
     * @throws ValidationException when there is no challenge (expired) or the code is wrong
     * @throws TooManyLoginAttempts
     */
    public function handle(
        Request $request,
        #[\SensitiveParameter] ?string $code,
        #[\SensitiveParameter] ?string $recoveryCode,
        bool $trustDevice,
    ): User {
        $user = TwoFactorChallenge::user($request->session());

        if ($user === null) {
            throw ValidationException::withMessages([
                'code' => [__('This sign-in has expired. Please sign in again.')],
            ]);
        }

        $usingRecovery = $recoveryCode !== null && $recoveryCode !== '';

        $keys = AttemptThrottle::keys($usingRecovery ? 'two-factor-recovery' : 'two-factor', (string) $user->getKey(), (string) $request->ip());
        $this->throttle->attempt($keys);

        $codesLeft = null;

        $valid = $usingRecovery
            ? ($codesLeft = $this->twoFactor->useRecoveryCode($user, $recoveryCode)) !== null
            : $code !== null && $this->twoFactor->verify($user, $code);

        if (! $valid) {
            $this->recordFailure($request, $user, $keys, $usingRecovery);

            throw ValidationException::withMessages([
                $usingRecovery ? 'recovery_code' : 'code' => [
                    $usingRecovery ? __('This recovery code is not valid.') : __('This code is not valid.'),
                ],
            ]);
        }

        $this->throttle->succeed($keys);

        if ($usingRecovery) {
            AuthActivity::log(AuthActivity::TWO_FACTOR_RECOVERY_USED, $user, $request, ['codes_left' => $codesLeft]);
            $user->notify(new TwoFactorChangedNotification(TwoFactorChangedNotification::RECOVERY_CODE_USED, $codesLeft, $request->ip()));
        }

        if ($trustDevice) {
            $this->trustedDevices->trust($user);
        }

        return $this->completeLogin->handle(
            $request,
            $user,
            $usingRecovery ? CompleteLogin::VIA_RECOVERY_CODE : CompleteLogin::VIA_CODE,
        );
    }

    /**
     * @param  ThrottleKeys  $keys
     */
    private function recordFailure(Request $request, User $user, array $keys, bool $usingRecovery): void
    {
        $result = $this->throttle->recordFailure($keys, daily: ! $usingRecovery);

        AuthActivity::log(AuthActivity::TWO_FACTOR_FAILED, $user, $request, [
            'method' => $usingRecovery ? 'recovery_code' : 'code',
        ]);

        if ($result['cooldown_minutes'] === null) {
            return;
        }

        AuthActivity::log(AuthActivity::TWO_FACTOR_COOLDOWN, $user, $request, [
            'failures' => $result['failures'],
            'cooldown_minutes' => $result['cooldown_minutes'],
        ]);

        $user->notify(new LoginCooldownNotification($result['failures'], $result['cooldown_minutes'], $request->ip()));
    }
}
