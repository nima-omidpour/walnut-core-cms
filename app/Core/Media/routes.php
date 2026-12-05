<?php

use App\Core\Api\AdminApi;
use App\Core\Media\Http\Controllers\MediaController;
use App\Core\Media\Http\Controllers\MediaFolderController;
use App\Core\Media\Http\Controllers\MediaUploadController;
use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaFolder;
use App\Core\Media\Models\MediaUpload;
use Illuminate\Support\Facades\Route;

/*
| Media library API (docs/04, ADR 0008). Every route has a `can:` middleware (MediaPolicy,
| MediaFolderPolicy, MediaUploadPolicy). Folders and uploads come before {media}, which only
| matches numbers. tests/Support/PermissionMatrix.php lists every route with its permission.
*/

AdminApi::routes(function (): void {
    Route::get('media/folders', [MediaFolderController::class, 'index'])
        ->middleware('can:viewAny,'.MediaFolder::class)->name('media.folders.index');
    Route::post('media/folders', [MediaFolderController::class, 'store'])
        ->middleware('can:create,'.MediaFolder::class)->name('media.folders.store');
    Route::patch('media/folders/{folder}', [MediaFolderController::class, 'update'])
        ->middleware('can:update,folder')->whereNumber('folder')->name('media.folders.update');
    Route::delete('media/folders/{folder}', [MediaFolderController::class, 'destroy'])
        ->middleware('can:delete,folder')->whereNumber('folder')->name('media.folders.destroy');

    // Chunked uploads, for files larger than one request may carry on this host.
    Route::post('media/uploads', [MediaUploadController::class, 'store'])
        ->middleware('can:create,'.MediaUpload::class)->name('media.uploads.store');
    Route::post('media/uploads/{upload}/chunks', [MediaUploadController::class, 'chunk'])
        ->middleware('can:update,upload')->whereUlid('upload')->name('media.uploads.chunk');
    Route::post('media/uploads/{upload}/complete', [MediaUploadController::class, 'complete'])
        ->middleware('can:update,upload')->whereUlid('upload')->name('media.uploads.complete');
    Route::delete('media/uploads/{upload}', [MediaUploadController::class, 'destroy'])
        ->middleware('can:delete,upload')->whereUlid('upload')->name('media.uploads.destroy');

    Route::get('media/summary', [MediaController::class, 'summary'])
        ->middleware('can:viewAny,'.Media::class)->name('media.summary');

    Route::get('media', [MediaController::class, 'index'])
        ->middleware('can:viewAny,'.Media::class)->name('media.index');
    Route::post('media', [MediaController::class, 'store'])
        ->middleware('can:create,'.Media::class)->name('media.store');
    Route::get('media/{media}', [MediaController::class, 'show'])
        ->middleware('can:view,media')->whereNumber('media')->name('media.show');
    Route::patch('media/{media}', [MediaController::class, 'update'])
        ->middleware('can:update,media')->whereNumber('media')->name('media.update');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])
        ->middleware('can:delete,media')->whereNumber('media')->name('media.destroy');
});
