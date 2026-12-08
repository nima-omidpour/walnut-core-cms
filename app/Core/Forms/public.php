<?php

use App\Core\Forms\Http\Controllers\PublicFormController;
use Illuminate\Support\Facades\Route;

/*
| The public form endpoint (docs/04, docs/07 "Public forms", ADR 0019). Deliberately outside the
| `web` group: no session and no CSRF token, so pages with forms stay cacheable for guests.
*/

Route::post('/forms/{form}', [PublicFormController::class, 'submit'])
    ->middleware(['site.maintenance', 'throttle:forms'])
    ->whereNumber('form')
    ->name('forms.submit');

Route::get('/forms/{form}/sent', [PublicFormController::class, 'thanks'])
    ->middleware('site.maintenance')
    ->whereNumber('form')
    ->name('forms.sent');
