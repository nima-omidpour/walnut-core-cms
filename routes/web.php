<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// The React admin is a single-page app: /admin and every deep link under it (/admin/users, ...)
// get the same Blade shell, and the client router takes over. Only GET: the POST routes under
// /admin (login, logout, ...) are declared in the Auth module.
Route::view('/admin/{path?}', 'admin.shell')->where('path', '.*')->name('admin.shell');
