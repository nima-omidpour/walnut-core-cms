<?php

use App\Core\Api\AdminApi;
use App\Core\System\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;

/*
| System tools (docs/04, task 3.10). Every route has a `can:` middleware (SystemPolicy); reading
| the logs also needs a recent password confirmation (423, docs/07).
*/

AdminApi::routes(function (): void {
    Route::get('system', [SystemController::class, 'show'])
        ->middleware('can:system.view')->name('system.show');
    Route::post('system/cache', [SystemController::class, 'clearCache'])
        ->middleware('can:system.cache')->name('system.cache');
    Route::get('system/logs', [SystemController::class, 'logs'])
        ->middleware(['can:system.logs', 'password.confirm'])->name('system.logs');
});
