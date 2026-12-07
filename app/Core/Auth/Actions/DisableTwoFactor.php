<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Auth\Notifications\TwoFactorChangedNotification;
use App\Core\Auth\Support\AuthActivity;
use App\Core\Users\Exceptions\PrivilegeEscalation;
use App\Core\Users\Support\PrivilegeGuard;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Turns two-factor authentication off: removes the secret and recovery codes, which also makes
 * every trusted-device cookie of the account useless. The owner is emailed.
 *
 * - Done by the user themselves (their profile), or
 * - by someone who may manage them (the users screen), for a lost phone and lost recovery codes,
 * - or from the server's command line, when no one else can.
 *
 * If a role of the user requires two-factor, they must set it up again before using the admin.
 */
final class DisableTwoFactor
{
    public function __construct(private readonly PrivilegeGuard $guard) {}

    /**
     * @throws ValidationException when two-factor is not set up
     * @throws PrivilegeEscalation when the actor may not manage the target
     */
    public function handle(Request $request, User $actor, User $target): void
    {
        $byOwner = $actor->is($target);

        if (! $byOwner) {
            $this->guard->assertMayManageUser($actor, $target);
        }

        $this->clear($target);

        if ($byOwner) {
            AuthActivity::log(AuthActivity::TWO_FACTOR_DISABLED, $target, $request);
            $target->notify(new TwoFactorChangedNotification(TwoFactorChangedNotification::DISABLED));

            return;
        }

        ActivityLog::record(ActivityLog::USERS, 'two_factor_reset', $target, $target->name, [], $actor);
        $target->notify(new TwoFactorChangedNotification(TwoFactorChangedNotification::RESET));
    }

    /**
     * From the server's command line (`walnut:two-factor-reset`), for a locked-out Super Admin.
     *
     * @throws ValidationException when two-factor is not set up
     */
    public function fromConsole(User $target): void
    {
        $this->clear($target);

        ActivityLog::record(ActivityLog::USERS, 'two_factor_reset', $target, $target->name);
        $target->notify(new TwoFactorChangedNotification(TwoFactorChangedNotification::RESET));
    }

    /**
     * @throws ValidationException when two-factor is not set up
     */
    private function clear(User $target): void
    {
        if ($target->two_factor_secret === null) {
            throw ValidationException::withMessages([
                'two_factor' => [__('Two-factor authentication is off.')],
            ]);
        }

        $target->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_used_step' => null,
        ])->save();
    }
}
