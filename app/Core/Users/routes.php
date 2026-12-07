<?php

use App\Core\Api\AdminApi;
use App\Core\Users\Http\Controllers\PermissionController;
use App\Core\Users\Http\Controllers\RoleController;
use App\Core\Users\Http\Controllers\UserController;
use App\Core\Users\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Users, roles and permissions API (docs/04). Every route has a `can:` middleware that calls a
| Policy, so a missing permission is a 403 before anything else happens. Changes also need a
| recent password confirmation (423), which comes after the permission check. The route-walking
| test in tests/Feature/Users/PermissionMatrixTest.php fails for any /api/admin/v1 route that
| is not covered there.
*/

AdminApi::routes(function (): void {
    Route::get('users', [UserController::class, 'index'])
        ->middleware('can:viewAny,'.User::class)->name('users.index');
    Route::post('users', [UserController::class, 'store'])
        ->middleware(['can:create,'.User::class, 'password.confirm'])->name('users.store');
    Route::get('users/{user}', [UserController::class, 'show'])
        ->middleware('can:view,user')->name('users.show');
    Route::patch('users/{user}', [UserController::class, 'update'])
        ->middleware(['can:update,user', 'password.confirm'])->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->middleware(['can:delete,user', 'password.confirm'])->name('users.destroy');
    // Turning off someone's two-factor (task 3.6) is an update of that user.
    Route::delete('users/{user}/two-factor', [UserController::class, 'resetTwoFactor'])
        ->middleware(['can:update,user', 'password.confirm'])->name('users.two-factor.destroy');

    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('can:viewAny,'.Role::class)->name('roles.index');
    Route::post('roles', [RoleController::class, 'store'])
        ->middleware(['can:create,'.Role::class, 'password.confirm'])->name('roles.store');
    Route::get('roles/{role}', [RoleController::class, 'show'])
        ->middleware('can:view,role')->name('roles.show');
    Route::patch('roles/{role}', [RoleController::class, 'update'])
        ->middleware(['can:update,role', 'password.confirm'])->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->middleware(['can:delete,role', 'password.confirm'])->name('roles.destroy');

    Route::get('permissions', PermissionController::class)
        ->middleware('can:viewAny,'.Role::class)->name('permissions.index');
});
