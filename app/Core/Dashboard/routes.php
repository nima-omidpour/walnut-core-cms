<?php

use App\Core\Api\AdminApi;
use App\Core\Dashboard\DashboardWidgets;
use App\Core\Dashboard\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// The dashboard API (docs/04, task 1.21). DashboardPolicy lets every signed-in user in; each card
// is offered only to users who hold its permission.
AdminApi::routes(function (): void {
    Route::get('dashboard', DashboardController::class)
        ->middleware('can:viewAny,'.DashboardWidgets::class)->name('dashboard');
});
