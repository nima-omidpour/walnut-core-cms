<?php

use App\Core\Api\AdminApi;
use App\Core\Settings\Http\Controllers\SettingsController;
use App\Core\Settings\SettingsRegistry;
use Illuminate\Support\Facades\Route;

/*
| Settings API (docs/04, task 1.14). Every route has a `can:` middleware (SettingsPolicy, through
| the abilities registered in SettingsServiceProvider). Header and footer scripts (the `scripts`
| group) have their own route, which also needs password confirmation (docs/07).
*/

$plain = array_values(array_diff(array_keys(app(SettingsRegistry::class)->groups()), ['scripts']));

AdminApi::routes(function () use ($plain): void {
    Route::get('settings', [SettingsController::class, 'index'])
        ->middleware('can:settings.viewAny')
        ->name('settings.index');

    Route::patch('settings/scripts', [SettingsController::class, 'updateScripts'])
        ->middleware(['can:settings.scripts.update', 'password.confirm'])
        ->name('settings.scripts.update');

    Route::patch('settings/{group}', [SettingsController::class, 'update'])
        ->middleware('can:settings.update,group')
        ->whereIn('group', $plain)
        ->name('settings.update');
});
