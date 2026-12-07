<?php

declare(strict_types=1);

namespace App\Core\Auth\Console;

use App\Core\Auth\Actions\DisableTwoFactor;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Turns off two-factor authentication for one account, for when its owner lost both the phone
 * and the recovery codes and nobody can do it from the users screen (e.g. the only Super Admin).
 * Needs shell access to the server (cPanel Terminal or SSH); the owner is emailed.
 */
final class ResetTwoFactorCommand extends Command
{
    protected $signature = 'walnut:two-factor-reset {email : the account\'s email address}';

    protected $description = 'Turn off two-factor authentication for one account';

    public function handle(DisableTwoFactor $disable): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('No account with that email address.');

            return self::FAILURE;
        }

        try {
            $disable->fromConsole($user);
        } catch (ValidationException) {
            $this->info('Two-factor authentication is already off for this account.');

            return self::SUCCESS;
        }

        $this->info('Two-factor authentication is off. The owner can sign in with the password and set it up again.');

        return self::SUCCESS;
    }
}
