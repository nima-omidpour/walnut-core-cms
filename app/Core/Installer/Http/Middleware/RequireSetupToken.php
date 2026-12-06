<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Middleware;

use App\Core\Installer\Http\Controllers\InstallerController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Every installer step after the first needs a session that entered the setup token. */
final class RequireSetupToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get(InstallerController::SESSION_VERIFIED) !== true) {
            return redirect()->route('installer.show');
        }

        return $next($request);
    }
}
