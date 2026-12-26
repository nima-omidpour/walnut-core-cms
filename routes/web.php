<?php

use App\Core\I18n\SiteRoutes;
use App\Core\PageCache\Http\Middleware\StartSessionIfResumed;
use App\Core\Site\Http\Controllers\SiteController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// The React admin is a single-page app: /admin and every deep link under it (/admin/users, ...)
// get the same Blade shell, and the client router takes over. Only GET: the POST routes under
// /admin (login, logout, ...) are declared in the Auth module.
Route::view('/admin/{path?}', 'admin.shell')->where('path', '.*')->name('admin.shell');

// The public site (task 1.15), rendered by the active theme. Pages are flat at /{slug}, posts at
// /blog/{slug}, custom content types at /{prefix}/{slug}; archives use English prefixes and
// Jalali dates (docs/07). Pages past the end of a
// list, and anything not published, are 404s. The page route catches every other single segment,
// so it stays last; EntryUrl::RESERVED_PAGE_SLUGS keeps pages off the prefixes used here.
//
// Guest page cache (task 1.19, docs/07): these GET-only routes start a session only for a
// visitor who already has one (site.session), so guests get pages without cookies, which
// site.cache can store. They have no forms that post, so the CSRF middleware is not needed.
// Search results are never cached.
//
// Every route exists once per language: `/ar/blog` is `/blog` in Arabic (ADR 0020).
SiteRoutes::localized(function (): void {
    Route::middleware(['site.session', 'site.maintenance'])
        ->withoutMiddleware([...StartSessionIfResumed::SESSION_MIDDLEWARE, PreventRequestForgery::class])
        ->controller(SiteController::class)
        ->group(function (): void {
            Route::get('/search', 'search')->name('site.search');

            Route::middleware('site.cache')->group(function (): void {
                Route::get('/', 'home')->name('home');
                Route::get('/blog', 'blog')->name('site.blog');
                Route::get('/blog/{slug}', 'post')->name('site.post');
                Route::get('/category/{slug}', 'category')->name('site.category');
                Route::get('/tag/{slug}', 'tag')->name('site.tag');
                Route::get('/author/{id}', 'author')->whereNumber('id')->name('site.author');
                Route::get('/archive/{year}/{month?}', 'archive')
                    ->where(['year' => '1[3-4][0-9]{2}', 'month' => '0[1-9]|1[0-2]'])
                    ->name('site.archive');
                // Custom content types (task 3.2): entries at /{prefix}/{slug}; the type's archive at
                // /{prefix} is answered by the page route, which checks the prefixes first.
                Route::get('/{prefix}/{slug}', 'typeEntry')
                    ->where('prefix', '[a-z0-9]+(?:-[a-z0-9]+)*')
                    ->name('site.type.entry');
                Route::get('/{slug}', 'page')->name('site.page');
            });
        });
});
