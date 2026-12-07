<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Data\RecoveryCodesData;
use App\Core\Auth\Notifications\TwoFactorChangedNotification;
use App\Core\Auth\Support\AuthActivity;
use App\Core\Auth\Support\TwoFactorAuthenticator;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Finishes the setup with a code from the authenticator app, which proves the app holds the
 * secret. Turns two-factor on, makes the recovery codes (returned once) and emails the owner.
 */
final class ConfirmTwoFactorSetup
{
    public function __construct(private readonly TwoFactorAuthenticator $twoFactor) {}

    /**
     * @throws ValidationException when no setup was started, it is already on, or the code is wrong
     */
    public function handle(Request $request, User $user, #[\SensitiveParameter] string $code): RecoveryCodesData
    {
        $secret = $user->two_factor_secret;

        if ($user->hasTwoFactorEnabled() || $secret === null) {
            throw ValidationException::withMessages([
                'code' => [__('Start the setup again: there is nothing to confirm.')],
            ]);
        }

        $step = $this->twoFactor->matchingStep($secret, $code, null);

        if ($step === null) {
            throw ValidationException::withMessages(['code' => [__('This code is not valid.')]]);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $codes,
            // This code cannot be used again to sign in.
            'two_factor_last_used_step' => $step,
        ])->save();

        AuthActivity::log(AuthActivity::TWO_FACTOR_ENABLED, $user, $request);
        $user->notify(new TwoFactorChangedNotification(TwoFactorChangedNotification::ENABLED));

        return new RecoveryCodesData($codes);
    }
}
