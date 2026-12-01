<?php

use App\Core\Auth\Http\Controllers\AuthController;
use App\Core\Auth\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

/*
| Session authentication for the admin SPA (docs/04). These are web routes (session + CSRF);
| the SPA first calls GET /sanctum/csrf-cookie. Never add them to the CSRF exception list.
*/

Route::middleware('web')->prefix('admin')->name('admin.')->group(function (): void {
    // Login has its own per-IP and per-account throttling and cooldown (LogIn action).
    Route::post('login', [AuthController::class, 'login'])->name('login');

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

Route::middleware(['api', 'auth:sanctum'])->prefix('api/admin/v1')->name('admin.api.')->group(function (): void {
    Route::get('me', MeController::class)->name('me');
});
