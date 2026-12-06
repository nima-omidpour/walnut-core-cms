<?php

use App\Core\Installer\Http\Controllers\InstallerController;
use App\Core\Installer\Http\Middleware\EnsureInstallerAvailable;
use App\Core\Installer\Http\Middleware\RequireSetupToken;
use Illuminate\Support\Facades\Route;

/*
| Web installer (task 2.1, docs/07). Web routes with session and CSRF; they answer 404 once the
| site is installed. Loaded before the public page route, which would otherwise take `install`
| as a page slug.
*/

Route::middleware(['web', EnsureInstallerAvailable::class])
    ->prefix('install')
    ->name('installer.')
    ->controller(InstallerController::class)
    ->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'verifyToken')->middleware('throttle:installer')->name('token');

        Route::middleware(RequireSetupToken::class)->group(function (): void {
            Route::get('requirements', 'requirements')->name('requirements');
            Route::get('database', 'database')->name('database');
            Route::post('database', 'saveDatabase')->middleware('throttle:installer')->name('database.save');
            Route::get('site', 'site')->name('site');
            Route::post('site', 'install')->middleware('throttle:installer')->name('install');
        });
    });
