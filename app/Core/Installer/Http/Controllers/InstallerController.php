<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Controllers;

use App\Core\Installer\Actions\CheckRequirements;
use App\Core\Installer\Actions\InstallSite;
use App\Core\Installer\Actions\TestDatabaseConnection;
use App\Core\Installer\Data\DatabaseCredentials;
use App\Core\Installer\Exceptions\InstallerException;
use App\Core\Installer\Http\Requests\DatabaseRequest;
use App\Core\Installer\Http\Requests\SetupTokenRequest;
use App\Core\Installer\Http\Requests\SiteRequest;
use App\Core\Installer\Installation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The web installer's steps (task 2.1): setup token, requirements, database, site and admin.
 * Server-rendered and usable without JavaScript. The work is done by the actions.
 */
final class InstallerController
{
    public const SESSION_VERIFIED = 'installer.verified';

    public const SESSION_DATABASE = 'installer.database';

    public function show(Request $request, Installation $installation): View|RedirectResponse
    {
        if ($request->session()->get(self::SESSION_VERIFIED) === true) {
            return redirect()->route('installer.requirements');
        }

        // Made on the first visit; the owner reads it from storage in the file manager.
        $installation->token();

        return view('installer.token', ['tokenFile' => 'storage/'.Installation::TOKEN_FILE]);
    }

    public function verifyToken(SetupTokenRequest $request, Installation $installation): RedirectResponse
    {
        if (! $installation->tokenMatches((string) $request->validated('token'))) {
            return back()->withErrors(['token' => __('This setup token is not correct.')]);
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_VERIFIED, true);

        return redirect()->route('installer.requirements');
    }

    public function requirements(CheckRequirements $requirements): View
    {
        $checks = $requirements->handle();

        return view('installer.requirements', [
            'checks' => collect($checks)->groupBy('group'),
            'passed' => CheckRequirements::allPassed($checks),
        ]);
    }

    public function database(Request $request, CheckRequirements $requirements): View|RedirectResponse
    {
        if (! CheckRequirements::allPassed($requirements->handle())) {
            return redirect()->route('installer.requirements');
        }

        $saved = $this->savedDatabase($request);

        return view('installer.database', [
            'database' => $saved ?? new DatabaseCredentials('localhost', 3306, '', '', ''),
        ]);
    }

    public function saveDatabase(DatabaseRequest $request, TestDatabaseConnection $test): RedirectResponse
    {
        $credentials = $request->credentials();

        try {
            $version = $test->handle($credentials);
        } catch (InstallerException $e) {
            return back()->withErrors(['connection' => $e->getMessage()])->withInput($request->except('password'));
        }

        // The session is encrypted while the installer runs (InstallerServiceProvider).
        $request->session()->put(self::SESSION_DATABASE, $credentials->toArray());

        return redirect()->route('installer.site')->with('database_version', $version);
    }

    public function site(Request $request): View|RedirectResponse
    {
        if ($this->savedDatabase($request) === null) {
            return redirect()->route('installer.database');
        }

        return view('installer.site', [
            'siteUrl' => $request->root(),
        ]);
    }

    public function install(SiteRequest $request, InstallSite $install): View|RedirectResponse
    {
        $credentials = $this->savedDatabase($request);
        if ($credentials === null) {
            return redirect()->route('installer.database');
        }

        $site = $request->siteData();

        try {
            $install->handle($credentials, $site, $request);
        } catch (InstallerException $e) {
            return back()
                ->withErrors(['install' => $e->getMessage()])
                ->withInput($request->except('admin_password', 'admin_password_confirmation'));
        }

        // The database password must not stay in a session file.
        $request->session()->invalidate();

        return view('installer.done', [
            'adminUrl' => rtrim($site['site_url'], '/').'/admin',
            'siteUrl' => $site['site_url'],
            'email' => $site['admin_email'],
        ]);
    }

    private function savedDatabase(Request $request): ?DatabaseCredentials
    {
        $saved = $request->session()->get(self::SESSION_DATABASE);

        return is_array($saved) ? DatabaseCredentials::fromArray($saved) : null;
    }
}
