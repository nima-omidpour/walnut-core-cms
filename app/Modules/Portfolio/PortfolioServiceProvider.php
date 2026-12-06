<?php

declare(strict_types=1);

namespace App\Modules\Portfolio;

use App\Core\Content\Types\ContentField;
use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use Illuminate\Support\ServiceProvider;

/**
 * The sample module for custom content types (task 3.2, ADR 0012): a portfolio of projects at
 * `/portfolio/{slug}`, listed at `/portfolio`, with a few custom fields and its own "project
 * type" taxonomy (created by this module's migration). It ships switched off:
 *
 *     php artisan module:enable Portfolio && php artisan migrate
 *
 * The admin then shows "Portfolio" in its menu, with a list and an editor built from the type,
 * and the public site renders projects with the theme's `entry` and `archive` views (or
 * `entry-project` and `archive-project` when the theme has them).
 */
final class PortfolioServiceProvider extends ServiceProvider
{
    /** The taxonomy key the migration creates. */
    public const TAXONOMY = 'project_type';

    public function register(): void
    {
        $this->app->make(ContentTypeRegistry::class)->register(new ContentType(
            name: 'project',
            label: 'Portfolio',
            singularLabel: 'Project',
            prefix: 'portfolio',
            archive: true,
            fields: [
                ContentField::text('client', 'Client', required: true, max: 120),
                ContentField::select('service', 'Service', [
                    'website' => 'Website',
                    'app' => 'Mobile app',
                    'branding' => 'Branding',
                    'other' => 'Other',
                ]),
                ContentField::date('completed_on', 'Completed on'),
                ContentField::url('website', 'Project address', help: 'The live site or app store page, starting with https://'),
                ContentField::number('duration', 'Duration (weeks)', min: 1, max: 520),
                ContentField::media('logo', 'Client logo'),
                ContentField::boolean('featured', 'Featured project'),
                ContentField::textarea('testimonial', 'Client testimonial', max: 1000),
            ],
            taxonomies: [self::TAXONOMY],
            icon: 'Briefcase',
        ));
    }

    public function boot(): void
    {
        // Persian labels for the type and its fields; they are source strings passed through __().
        $this->loadJsonTranslationsFrom(__DIR__.'/lang');
    }
}
