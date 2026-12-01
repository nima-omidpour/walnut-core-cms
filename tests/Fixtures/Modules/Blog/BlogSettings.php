<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Blog;

use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * Test fixture: a settings group declared by a module.
 */
final class BlogSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'blog';
    }

    public static function definitions(): array
    {
        return [
            'posts_per_page' => SettingDefinition::integer(10, ['min:1', 'max:100']),
        ];
    }
}
