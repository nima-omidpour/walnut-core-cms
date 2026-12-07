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
 * Replaces the signed-in user's recovery codes; the old ones stop working. The new codes are
 * returned once and the owner is emailed.
 */
final class RegenerateRecoveryCodes
{
    public function __construct(private readonly TwoFactorAuthenticator $twoFactor) {}

    /**
     * @throws ValidationException when two-factor is off
     */
    public function handle(Request $request, User $user): RecoveryCodesData
    {
        if (! $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'two_factor' => [__('Two-factor authentication is off.')],
            ]);
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        AuthActivity::log(AuthActivity::TWO_FACTOR_RECOVERY_CODES, $user, $request);
        $user->notify(new TwoFactorChangedNotification(TwoFactorChangedNotification::RECOVERY_CODES));

        return new RecoveryCodesData($codes);
    }
}
