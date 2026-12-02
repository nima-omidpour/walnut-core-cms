<?php

declare(strict_types=1);

namespace App\Core\Themes\Console;

use App\Core\Themes\Actions\PublishThemeAssets;
use App\Core\Themes\Exceptions\InvalidThemeException;
use App\Core\Themes\ThemeManager;
use App\Core\Themes\ThemeRepository;
use Illuminate\Console\Command;

final class ThemePublishCommand extends Command
{
    protected $signature = 'theme:publish {theme? : A theme folder name; by default the active theme and its parent}';

    protected $description = 'Copy theme assets to public/themes so the web server can serve them';

    public function handle(ThemeManager $manager, ThemeRepository $themes, PublishThemeAssets $publish): int
    {
        $slug = $this->argument('theme');

        if (is_string($slug)) {
            try {
                $targets = [$themes->find($slug)];
            } catch (InvalidThemeException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
        } else {
            $targets = $manager->chain();
        }

        if ($targets === []) {
            $this->warn('No usable theme to publish.');

            return self::FAILURE;
        }

        foreach ($targets as $theme) {
            $result = $publish->handle($theme);
            $this->info(sprintf('%s: %d file(s) published.', $theme->slug, count($result['copied'])));

            foreach ($result['skipped'] as $path) {
                $this->warn("  skipped {$path} (not an allowed asset type)");
            }
        }

        return self::SUCCESS;
    }
}
