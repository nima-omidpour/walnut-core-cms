<?php

use App\Core\Api\AdminApi;
use App\Core\Redirects\Http\Controllers\NotFoundLogController;
use App\Core\Redirects\Http\Controllers\RedirectController;
use App\Core\Redirects\Models\Redirect;
use Illuminate\Support\Facades\Route;

/*
| Redirects and the 404 log (docs/04, task 1.17). Every route has a `can:` middleware
| (RedirectPolicy, `redirects.manage`). Named routes come before {redirect}, which only matches numbers.
*/

AdminApi::routes(function (): void {
    Route::get('redirects', [RedirectController::class, 'index'])
        ->middleware('can:viewAny,'.Redirect::class)->name('redirects.index');
    Route::post('redirects', [RedirectController::class, 'store'])
        ->middleware('can:create,'.Redirect::class)->name('redirects.store');
    Route::post('redirects/import', [RedirectController::class, 'import'])
        ->middleware('can:create,'.Redirect::class)->name('redirects.import');
    Route::post('redirects/bulk', [RedirectController::class, 'bulk'])
        ->middleware('can:create,'.Redirect::class)->name('redirects.bulk');
    Route::patch('redirects/{redirect}', [RedirectController::class, 'update'])
        ->middleware('can:update,redirect')->whereNumber('redirect')->name('redirects.update');
    Route::delete('redirects/{redirect}', [RedirectController::class, 'destroy'])
        ->middleware('can:delete,redirect')->whereNumber('redirect')->name('redirects.destroy');

    Route::get('not-found-log', [NotFoundLogController::class, 'index'])
        ->middleware('can:viewAny,'.Redirect::class)->name('not-found-log.index');
    Route::delete('not-found-log', [NotFoundLogController::class, 'clear'])
        ->middleware('can:viewAny,'.Redirect::class)->name('not-found-log.clear');
    Route::delete('not-found-log/{notFoundLog}', [NotFoundLogController::class, 'destroy'])
        ->middleware('can:viewAny,'.Redirect::class)->whereNumber('notFoundLog')->name('not-found-log.destroy');
});
