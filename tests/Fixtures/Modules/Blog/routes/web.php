<?php

use Illuminate\Support\Facades\Route;

Route::get('/blog-fixture', fn () => 'blog fixture ok')->name('fixtures.blog.index');
