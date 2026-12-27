<?php

declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Auth\Console\ResetTwoFactorCommand;
use App\Core\Auth\Support\LoginPage;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

final class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ResetTwoFactorCommand::class]);
        }

        // The sign-in pages show the site's logo, picture and colour (task 4.7).
        ViewFacade::composer('admin.shell', function (View $view): void {
            $view->with('loginPage', $this->app->make(LoginPage::class)->details());
        });

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
