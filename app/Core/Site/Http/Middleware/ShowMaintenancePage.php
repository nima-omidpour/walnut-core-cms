<?php

declare(strict_types=1);

namespace App\Core\Site\Http\Middleware;

use App\Core\Settings\Groups\MaintenanceSettings;
use App\Core\Settings\SettingsManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Maintenance mode (task 1.14 setting): while it is on, visitors get the theme's maintenance
 * page with 503 and Retry-After, so search engines come back later instead of dropping pages.
 * Signed-in users still see the site, and the admin, its API and previews are not behind this.
 */
final class ShowMaintenancePage
{
    private const RETRY_AFTER = 3600;

    public function __construct(private readonly SettingsManager $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->settings->get(MaintenanceSettings::name(), 'mode') !== true || $request->user() !== null) {
            return $next($request);
        }

        $message = $this->settings->get(MaintenanceSettings::name(), 'message');

        return response()->view('theme::maintenance', [
            'message' => is_string($message) && trim($message) !== '' ? $message : null,
        ], 503, [
            'Retry-After' => (string) self::RETRY_AFTER,
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }
}
