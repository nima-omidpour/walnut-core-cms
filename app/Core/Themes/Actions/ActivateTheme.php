<?php

declare(strict_types=1);

namespace App\Core\Themes\Actions;

use App\Core\Settings\Actions\SaveSettingsGroup;
use App\Core\Settings\Groups\AppearanceSettings;
use App\Core\Themes\Exceptions\InvalidThemeException;
use App\Core\Themes\ThemeManager;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Switches the public site to a theme that is already on the server. The theme and its parent
 * are checked and their assets published first, so a broken theme or an unwritable public folder
 * leaves the current theme in place. The change is logged and clears the page cache (settings).
 */
final class ActivateTheme
{
    public function __construct(
        private readonly ThemeManager $themes,
        private readonly PublishThemeAssets $publish,
        private readonly SaveSettingsGroup $save,
        private readonly LoggerInterface $log,
    ) {}

    /**
     * @throws ValidationException when the theme cannot be used or its files cannot be copied
     */
    public function handle(User $actor, string $slug): void
    {
        try {
            $chain = $this->themes->chainFor($slug);
        } catch (InvalidThemeException $e) {
            throw ValidationException::withMessages([
                'theme' => [__('This theme cannot be used: :problems', ['problems' => implode('; ', $e->errors)])],
            ]);
        }

        try {
            foreach ($chain as $theme) {
                $this->publish->handle($theme);
            }
        } catch (Throwable $e) {
            $this->log->error('Theme assets could not be published.', ['theme' => $slug, 'exception' => $e]);

            throw ValidationException::withMessages([
                'theme' => [__('The theme files could not be copied to the public folder. Check its permissions.')],
            ]);
        }

        $this->save->handle($actor, AppearanceSettings::name(), ['theme' => $slug]);

        // The rest of this request uses the new theme.
        $this->themes->boot();
    }
}
