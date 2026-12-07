<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Data\TwoFactorSetupData;
use App\Core\Auth\Support\TwoFactorAuthenticator;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Starts setting up two-factor authentication for the signed-in user: makes a new secret and
 * returns it with its QR code. Nothing changes at sign-in until ConfirmTwoFactorSetup accepts
 * a code from the app. Starting again replaces an unconfirmed secret.
 */
final class StartTwoFactorSetup
{
    public function __construct(private readonly TwoFactorAuthenticator $twoFactor) {}

    /**
     * @throws ValidationException when two-factor is already on
     */
    public function handle(User $user): TwoFactorSetupData
    {
        if ($user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'two_factor' => [__('Two-factor authentication is already on.')],
            ]);
        }

        $secret = $this->twoFactor->generateSecret();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_step' => null,
        ])->save();

        return new TwoFactorSetupData(
            secret: $secret,
            qr_code: $this->twoFactor->qrCodeDataUri($this->twoFactor->otpauthUrl($user, $secret)),
        );
    }
}
