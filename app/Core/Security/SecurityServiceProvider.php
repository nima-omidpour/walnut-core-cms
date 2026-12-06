<?php

declare(strict_types=1);

namespace App\Core\Security;

use App\Core\Installer\Installation;
use App\Core\Security\Http\SafeFetcher;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

/**
 * Security hardening that is not tied to one feature (task 2.5, docs/07): the SSRF-guarded HTTP
 * client for server-side fetches, and absolute URLs built from APP_URL.
 *
 * The security headers are global middleware (bootstrap/app.php), log redaction is a tap on the
 * log channels (config/logging.php) and the retention jobs are in routes/console.php.
 */
final class SecurityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SafeFetcher::class);
    }

    public function boot(): void
    {
        // docs/07 "Absolute URLs": in production every absolute URL (links in emails, sitemaps,
        // canonicals, redirects) starts with APP_URL, whatever Host header the request carried,
        // so a forged Host cannot poison a password-reset link or a cached page. TrustHosts
        // already refuses foreign hosts; this also covers the subdomains it lets through.
        // Before installation APP_URL is still the request's own address (InstallerServiceProvider).
        if (! $this->app->isProduction() || ! $this->app->make(Installation::class)->isInstalled()) {
            return;
        }

        $root = rtrim((string) config('app.url'), '/');
        if ($root === '') {
            return;
        }

        URL::forceRootUrl($root);
        if (str_starts_with(strtolower($root), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
