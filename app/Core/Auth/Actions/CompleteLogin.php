<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Support\AuthActivity;
use App\Core\Auth\Support\SessionTimeouts;
use App\Core\Auth\Support\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;

/**
 * Signs a user in once every check has passed (password, and the two-factor code when one is
 * needed): regenerates the session ID, starts the session timeouts, records the login.
 */
final class CompleteLogin
{
    /** How the second factor was given, for the activity log. */
    public const VIA_PASSWORD = 'password';

    public const VIA_CODE = 'two_factor_code';

    public const VIA_RECOVERY_CODE = 'recovery_code';

    public const VIA_TRUSTED_DEVICE = 'trusted_device';

    public function __construct(private readonly AuthFactory $auth) {}

    public function handle(Request $request, User $user, string $via): User
    {
        TwoFactorChallenge::clear($request->session());

        $this->auth->guard('web')->login($user);
        $request->session()->regenerate();
        SessionTimeouts::start($request->session());

        // Someone who must set up two-factor first has just typed their password: the setup
        // screen right after sign-in does not ask for it again (the rest of the admin stays
        // blocked until the setup is done, RequireTwoFactorSetup).
        if (! $user->hasTwoFactorEnabled() && $user->requiresTwoFactor()) {
            $request->session()->passwordConfirmed();
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        AuthActivity::log(AuthActivity::LOGIN, $user, $request, ['via' => $via]);

        return $user;
    }
}
