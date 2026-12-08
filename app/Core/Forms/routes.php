<?php

use App\Core\Api\AdminApi;
use App\Core\Forms\Http\Controllers\FormController;
use App\Core\Forms\Http\Controllers\SubmissionController;
use App\Core\Forms\Models\Form;
use Illuminate\Support\Facades\Route;

/*
| Forms and what visitors sent (docs/04, task 3.4). Every route has a `can:` middleware
| (FormPolicy: forms.view reads, forms.manage changes and deletes).
*/

AdminApi::routes(function (): void {
    Route::get('forms', [FormController::class, 'index'])
        ->middleware('can:viewAny,'.Form::class)->name('forms.index');
    Route::get('form-options', [FormController::class, 'options'])
        ->middleware('can:options,'.Form::class)->name('forms.options');
    Route::post('forms', [FormController::class, 'store'])
        ->middleware('can:create,'.Form::class)->name('forms.store');

    // scopeBindings: a message is only found under its own form.
    Route::prefix('forms/{form}')->whereNumber(['form', 'submission', 'index'])->scopeBindings()->group(function (): void {
        Route::get('/', [FormController::class, 'show'])
            ->middleware('can:view,form')->name('forms.show');
        Route::patch('/', [FormController::class, 'update'])
            ->middleware('can:update,form')->name('forms.update');
        Route::delete('/', [FormController::class, 'destroy'])
            ->middleware('can:delete,form')->name('forms.destroy');

        Route::get('submissions', [SubmissionController::class, 'index'])
            ->middleware('can:view,form')->name('forms.submissions.index');
        Route::get('submissions/export', [SubmissionController::class, 'export'])
            ->middleware('can:view,form')->name('forms.submissions.export');
        // Deleting through this also needs forms.manage; the controller checks it.
        Route::post('submissions/bulk', [SubmissionController::class, 'bulk'])
            ->middleware('can:view,form')->name('forms.submissions.bulk');
        Route::get('submissions/{submission}', [SubmissionController::class, 'show'])
            ->middleware('can:view,form')->name('forms.submissions.show');
        Route::get('submissions/{submission}/files/{index}', [SubmissionController::class, 'file'])
            ->middleware('can:view,form')->name('forms.submissions.file');
    });
});
