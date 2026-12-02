<?php

use App\Core\Api\AdminApi;
use App\Core\Content\Http\Controllers\BlockTypeController;
use App\Core\Content\Http\Controllers\EntryController;
use App\Core\Content\Models\Entry;
use Illuminate\Support\Facades\Route;

/*
| Entries API (docs/04). Every route has a `can:` middleware that calls EntryPolicy; the
| object-level check (an Author edits only their own entries) happens there too. Routes on
| one entry also find trashed entries, so they can be read and restored; the actions refuse
| other changes to a trashed entry with 422.
| tests/Support/PermissionMatrix.php lists every route with its permission.
*/

AdminApi::routes(function (): void {
    // The block types the editor can use (ADR 0007); anyone who can read entries may list them.
    Route::get('blocks', BlockTypeController::class)
        ->middleware('can:viewAny,'.Entry::class)->name('blocks.index');

    Route::get('entries', [EntryController::class, 'index'])
        ->middleware('can:viewAny,'.Entry::class)->name('entries.index');
    Route::post('entries', [EntryController::class, 'store'])
        ->middleware('can:create,'.Entry::class)->name('entries.store');
    // Before {entry}, so "bulk" is never read as an id.
    Route::post('entries/bulk', [EntryController::class, 'bulk'])
        ->middleware('can:viewAny,'.Entry::class)->name('entries.bulk');

    Route::get('entries/{entry}', [EntryController::class, 'show'])
        ->middleware('can:view,entry')->withTrashed()->name('entries.show');
    Route::patch('entries/{entry}', [EntryController::class, 'update'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.update');
    Route::delete('entries/{entry}', [EntryController::class, 'destroy'])
        ->middleware('can:delete,entry')->withTrashed()->name('entries.destroy');

    Route::post('entries/{entry}/restore', [EntryController::class, 'restore'])
        ->middleware('can:restore,entry')->withTrashed()->name('entries.restore');
    Route::post('entries/{entry}/submit', [EntryController::class, 'submit'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.submit');
    Route::post('entries/{entry}/publish', [EntryController::class, 'publish'])
        ->middleware('can:publish,entry')->withTrashed()->name('entries.publish');
    Route::post('entries/{entry}/schedule', [EntryController::class, 'schedule'])
        ->middleware('can:publish,entry')->withTrashed()->name('entries.schedule');
    Route::post('entries/{entry}/unpublish', [EntryController::class, 'unpublish'])
        ->middleware('can:publish,entry')->withTrashed()->name('entries.unpublish');
});
