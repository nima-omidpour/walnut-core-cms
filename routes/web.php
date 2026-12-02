<?php

use Illuminate\Support\Facades\Route;

// The public home page, rendered by the active theme (content arrives with the Content module).
Route::view('/', 'theme::home')->name('home');

// The React admin is a single-page app: /admin and every deep link under it (/admin/users, ...)
// get the same Blade shell, and the client router takes over. Only GET: the POST routes under
// /admin (login, logout, ...) are declared in the Auth module.
Route::view('/admin/{path?}', 'admin.shell')->where('path', '.*')->name('admin.shell');
