<?php

declare(strict_types=1);

namespace App\Core\Auth\Actions;

use App\Core\Auth\Support\AuthActivity;
use App\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;

/**
 * Ends the session: logs out, invalidates the session and regenerates the CSRF token.
 */
final class LogOut
{
    public function __construct(private readonly AuthFactory $auth) {}

    public function handle(Request $request): void
    {
        $user = $request->user();

        if ($user instanceof User) {
            AuthActivity::log(AuthActivity::LOGOUT, $user, $request);
        }

        $this->auth->guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
