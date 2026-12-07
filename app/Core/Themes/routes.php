<?php

use App\Core\Api\AdminApi;
use App\Core\Themes\Http\Controllers\AppearanceController;
use Illuminate\Support\Facades\Route;

/*
| Appearance API (docs/04, task 3.8): the themes on the server, which one is in use, and its
| settings. Every route needs themes.manage (ThemePolicy).
*/

AdminApi::routes(function (): void {
    Route::get('appearance', [AppearanceController::class, 'show'])
        ->middleware('can:themes.manage')->name('appearance.show');
    Route::put('appearance/theme', [AppearanceController::class, 'activate'])
        ->middleware('can:themes.manage')->name('appearance.theme');
    Route::patch('appearance/settings', [AppearanceController::class, 'settings'])
        ->middleware('can:themes.manage')->name('appearance.settings');
});
