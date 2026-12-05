<?php

use App\Core\Api\AdminApi;
use App\Core\Navigation\Http\Controllers\MenuController;
use App\Core\Navigation\Models\Menu;
use Illuminate\Support\Facades\Route;

/*
| Menus API (docs/04). Every route has a `can:` middleware (MenuPolicy). `menus/locations`
| comes before {menu}, which only matches numbers.
*/

AdminApi::routes(function (): void {
    Route::get('menus/locations', [MenuController::class, 'locations'])
        ->middleware('can:viewAny,'.Menu::class)->name('menus.locations');

    Route::get('menus', [MenuController::class, 'index'])
        ->middleware('can:viewAny,'.Menu::class)->name('menus.index');
    Route::post('menus', [MenuController::class, 'store'])
        ->middleware('can:create,'.Menu::class)->name('menus.store');
    Route::get('menus/{menu}', [MenuController::class, 'show'])
        ->middleware('can:view,menu')->whereNumber('menu')->name('menus.show');
    Route::patch('menus/{menu}', [MenuController::class, 'update'])
        ->middleware('can:update,menu')->whereNumber('menu')->name('menus.update');
    Route::put('menus/{menu}/items', [MenuController::class, 'items'])
        ->middleware('can:update,menu')->whereNumber('menu')->name('menus.items');
    Route::delete('menus/{menu}', [MenuController::class, 'destroy'])
        ->middleware('can:delete,menu')->whereNumber('menu')->name('menus.destroy');
});
