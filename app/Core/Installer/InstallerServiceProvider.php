<?php

declare(strict_types=1);

namespace App\Core\Installer;

use App\Core\Installer\Console\LockInstallerCommand;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Throwable;

/**
 * The web installer (task 2.1). Registered first, because until the site is installed a fresh
 * upload has no .env: no APP_KEY, no database, and an APP_URL of localhost. For web requests in
 * that state this provider makes the app usable for the installer alone:
 *
 * - APP_KEY is the key the installer will write to .env (Installation::key()), so the session
 *   and CSRF cookies work;
 * - the session is stored in files, encrypted (it holds the database details between steps)
 *   and has its own cookie name; cache uses files and queued jobs run at once;
 * - APP_URL is the address the browser used, so the trusted-hosts check accepts it;
 * - the interface is Persian.
 *
 * Every other page redirects to /install (RedirectToInstaller). Console commands never get these
 * settings, so development with an .env but no lock file keeps working from the CLI.
 */
final class InstallerServiceProvider extends ServiceProvider
{
    /** False when storage cannot be written; the installer then only explains what to fix. */
    public static bool $storageWritable = true;

    public function register(): void
    {
        $installation = new Installation;
        $this->app->instance(Installation::class, $installation);

        if ($installation->isInstalled() || $this->app->runningInConsole()) {
            return;
        }

        $this->configureForInstaller($installation);
    }

    public function boot(): void
    {
        RateLimiter::for('installer', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([LockInstallerCommand::class]);
        }
    }

    private function configureForInstaller(Installation $installation): void
    {
        try {
            $key = $installation->key();
        } catch (Throwable) {
            // Nothing can be stored: a throwaway key and no session, enough to show the problem.
            self::$storageWritable = false;
            $key = 'base64:'.base64_encode(random_bytes(32));
        }

        /** @var Request $request */
        $request = $this->app->make('request');

        try {
            $url = $request->getSchemeAndHttpHost().$request->getBaseUrl();
        } catch (Throwable) {
            $url = (string) config('app.url');
        }

        config([
            'app.key' => $key,
            'app.url' => $url,
            'app.locale' => 'fa',
            'session.driver' => self::$storageWritable ? 'file' : 'array',
            'session.encrypt' => true,
            'session.cookie' => 'walnut_install',
            'session.path' => '/',
            'session.domain' => null,
            'session.secure' => $request->isSecure(),
            'cache.default' => self::$storageWritable ? 'file' : 'array',
            'queue.default' => 'sync',
        ]);
    }
}
