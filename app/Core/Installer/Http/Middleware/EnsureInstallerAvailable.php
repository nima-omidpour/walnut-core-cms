<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Middleware;

use App\Core\Installer\Installation;
use App\Core\Installer\InstallerServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Installer routes exist only while the site is not installed: afterwards they answer 404
 * (docs/07). When storage cannot be written the installer cannot keep its token, key or session,
 * so it only shows what to fix.
 */
final class EnsureInstallerAvailable
{
    public function __construct(private readonly Installation $installation) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_if($this->installation->isInstalled(), 404);

        if (! InstallerServiceProvider::$storageWritable) {
            return response()->view('installer.unwritable', [], 503);
        }

        $response = $next($request);

        // Installer pages hold the setup token form and database details: never cache or index them.
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
