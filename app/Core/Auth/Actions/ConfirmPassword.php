<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Support\AuthActivity;
use App\Models\User;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Confirms the current user's password, opening the window for sensitive actions
 * (docs/07: 15 minutes, `auth.password_timeout`).
 */
final class ConfirmPassword
{
    public function __construct(private readonly Hasher $hasher) {}

    /**
     * @throws ValidationException when the password is wrong
     */
    public function handle(Request $request, User $user, #[\SensitiveParameter] string $password): void
    {
        if (! $this->hasher->check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => [__('auth.password')]]);
        }

        $request->session()->passwordConfirmed();
        AuthActivity::log(AuthActivity::PASSWORD_CONFIRMED, $user, $request);
    }
}
