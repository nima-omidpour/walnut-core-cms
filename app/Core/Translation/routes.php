<?php

use App\Core\Api\AdminApi;
use App\Core\Content\Models\Entry;
use App\Core\Translation\Http\Controllers\TranslationController;
use Illuminate\Support\Facades\Route;

/*
| Automatic translation (docs/04, ADR 0021). RequestTranslation also checks EntryPolicy for each
| translation it would change. The throttles are there because each call may cost money.
*/

AdminApi::routes(function (): void {
    Route::get('entries/{entry}/translations', [TranslationController::class, 'index'])
        ->middleware('can:view,entry')->withTrashed()->name('entries.translations.index');
    Route::post('entries/{entry}/translations/automatic', [TranslationController::class, 'store'])
        ->middleware(['can:view,entry', 'can:create,'.Entry::class, 'throttle:30,1,translate'])->name('entries.translations.automatic');
    Route::post('entries/{entry}/translations/current', [TranslationController::class, 'current'])
        ->middleware('can:update,entry')->name('entries.translations.current');
    Route::post('settings/translation/test', [TranslationController::class, 'test'])
        ->middleware(['can:settings.update,"translation"', 'throttle:10,1,translation-test'])->name('settings.translation.test');
});
