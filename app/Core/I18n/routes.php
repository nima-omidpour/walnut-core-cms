<?php

use App\Core\Api\AdminApi;
use App\Core\Content\Models\Entry;
use App\Core\I18n\Http\Controllers\LanguageController;
use Illuminate\Support\Facades\Route;

AdminApi::routes(function (): void {
    // The site's languages (ADR 0020), for the lists, the editor and the menus.
    Route::get('languages', LanguageController::class)
        ->middleware('can:viewAny,'.Entry::class)->name('languages.index');
});
