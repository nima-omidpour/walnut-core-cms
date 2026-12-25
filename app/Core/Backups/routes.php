<?php

use App\Core\Api\AdminApi;
use App\Core\Backups\Http\Controllers\BackupController;
use Illuminate\Support\Facades\Route;

/*
| Backups (docs/04, task 2.7). Every route has a `can:` middleware (BackupPolicy). Starting a backup
| needs a recent password confirmation (423) and is limited to a few an hour. Creating the
| download link needs a recent password confirmation (423); the link itself is signed, lives two
| minutes and works only for the user it was made for.
*/

AdminApi::routes(function (): void {
    $file = '[A-Za-z0-9._-]+';

    Route::get('backups', [BackupController::class, 'index'])
        ->middleware('can:backups.view')->name('backups.index');
    Route::post('backups', [BackupController::class, 'store'])
        ->middleware(['can:backups.create', 'password.confirm', 'throttle:6,60,backups'])->name('backups.store');
    Route::post('backups/{file}/link', [BackupController::class, 'link'])
        ->middleware(['can:backups.download', 'password.confirm'])->where('file', $file)->name('backups.link');
    Route::get('backups/{file}', [BackupController::class, 'download'])
        ->middleware(['signed', 'can:backups.download'])->where('file', $file)->name('backups.download');
});
