<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Blog;

use Illuminate\Support\ServiceProvider;

/**
 * Test fixture: records that the module kernel registered it.
 */
final class BlogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->instance('fixtures.blog.registered', true);
    }
}
