<?php

declare(strict_types=1);

namespace App\Core\Media;

use App\Core\Content\Blocks\Media\MediaResolver;
use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaFolder;
use App\Core\Media\Models\MediaUpload;
use App\Core\Media\Policies\MediaFolderPolicy;
use App\Core\Media\Policies\MediaPolicy;
use App\Core\Media\Policies\MediaUploadPolicy;
use App\Core\Media\Support\LibraryMediaResolver;
use App\Core\Modules\PermissionRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * The media library (task 1.11, ADR 0008): declares the media.* permissions and policies, the
 * admin API routes, and lets image and gallery blocks find library images.
 */
final class MediaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Replaces the content module's NullMediaResolver. Scoped: it remembers the images it
        // looked up for one request or queued job.
        $this->app->scoped(MediaResolver::class, LibraryMediaResolver::class);
    }

    public function boot(): void
    {
        $this->app->make(PermissionRegistry::class)->register('Media', MediaPolicy::PERMISSIONS);

        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(MediaFolder::class, MediaFolderPolicy::class);
        Gate::policy(MediaUpload::class, MediaUploadPolicy::class);

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }
    }
}
