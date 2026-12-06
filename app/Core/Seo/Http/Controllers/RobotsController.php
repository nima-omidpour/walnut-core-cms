<?php

declare(strict_types=1);

namespace App\Core\Seo\Http\Controllers;

use App\Core\Seo\Actions\BuildRobotsTxt;
use Illuminate\Http\Response;

/** `GET /robots.txt`, from the search engine settings (there is no static file to shadow it). */
final class RobotsController
{
    public function __invoke(BuildRobotsTxt $build): Response
    {
        return response($build->handle(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
