<?php

use App\Core\Activity\Http\Controllers\ActivityController;
use App\Core\Api\AdminApi;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\Models\Activity;

/*
| The activity log (docs/04, task 2.6). Read-only; the `can:` middleware (ActivityPolicy,
| activity.view) guards it.
*/

AdminApi::routes(function (): void {
    Route::get('activity', [ActivityController::class, 'index'])
        ->middleware('can:viewAny,'.Activity::class)->name('activity.index');
});
