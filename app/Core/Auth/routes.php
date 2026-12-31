<?php

use App\Core\Api\AdminApi;
use App\Core\Auth\Http\Controllers\AuthController;
use App\Core\Auth\Http\Controllers\MeController;
use App\Core\Auth\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

/*
| Session authentication for the admin SPA (docs/04). These are web routes (session + CSRF);
| the SPA first calls GET /sanctum/csrf-cookie. Never add them to the CSRF exception list.
*/

Route::middleware('web')->prefix('admin')->name('admin.')->group(function (): void {
    // Login has its own per-IP and per-account throttling and cooldown (LogIn action).
    Route::post('login', [AuthController::class, 'login'])->name('login');

    // The second sign-in step when two-factor is on; throttled like login (PassTwoFactorChallenge).
    Route::post('two-factor-challenge', [AuthController::class, 'twoFactorChallenge'])->name('two-factor.challenge');

    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::post('reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');

    Route::middleware(['auth', 'auth.session'])->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::post('confirm-password', [AuthController::class, 'confirmPassword'])
            ->middleware('throttle:5,1')
            ->name('password.confirm');
    });
});

AdminApi::routes(function (): void {
    Route::get('me', MeController::class)->name('me');
    // The signed-in user's own language (task 4.14): open to every signed-in user, for their own
    // account only.
    Route::patch('me', [MeController::class, 'update'])->name('me.update');

    // The signed-in user's own two-factor settings (task 3.6): open to every signed-in user, for
    // their own account only, and each change needs a recent password confirmation (docs/07).
    // These stay reachable when a role requires two-factor and it is not set up yet.
    Route::post('me/two-factor', [TwoFactorController::class, 'store'])
        ->middleware('password.confirm')->name('two-factor.store');
    Route::post('me/two-factor/confirm', [TwoFactorController::class, 'confirm'])
        ->middleware(['password.confirm', 'throttle:6,1'])->name('two-factor.confirm');
    Route::post('me/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])
        ->middleware('password.confirm')->name('two-factor.recovery-codes');
    Route::delete('me/two-factor', [TwoFactorController::class, 'destroy'])
        ->middleware('password.confirm')->name('two-factor.destroy');
});
