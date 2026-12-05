<?php

declare(strict_types=1);

namespace App\Core\Seo;

use App\Core\Seo\View\SeoHead;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * The SEO module (task 1.16): the `<x-seo>` component that prints each public page's search
 * engine head. Entry and term SEO fields are saved by the content actions through SaveSeoMeta.
 */
final class SeoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Blade::component('seo', SeoHead::class);
    }
}
