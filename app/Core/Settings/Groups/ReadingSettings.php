<?php

declare(strict_types=1);

namespace App\Core\Settings\Groups;

use App\Core\Content\Models\Entry;
use App\Core\Content\Types\ContentType;
use App\Core\I18n\Locale;
use App\Core\Settings\SettingDefinition;
use App\Core\Settings\SettingsGroup;

/**
 * What the public site shows on its home page and how long its lists are (task 1.15). The home
 * page shows the latest posts unless a page is chosen; a chosen page that is no longer published
 * falls back to the latest posts.
 */
final class ReadingSettings extends SettingsGroup
{
    /** At most this many pages are offered as the front page. */
    private const MAX_PAGE_CHOICES = 500;

    public static function name(): string
    {
        return 'reading';
    }

    public static function definitions(): array
    {
        return [
            // An untrashed page.
            'front_page_id' => SettingDefinition::integer(null, [
                'nullable',
                'exists:entries,id,type,'.ContentType::PAGE.',deleted_at,NULL',
            ])->withOptions(self::pageChoices(...)),
            'posts_per_page' => SettingDefinition::integer(10, ['required', 'min:1', 'max:50'], 'number'),
        ];
    }

    /**
     * Untrashed pages, published ones marked as such, by title.
     *
     * @return list<array{value: int, label: string}>
     */
    private static function pageChoices(): array
    {
        return Entry::query()
            ->ofType(ContentType::PAGE)
            // Its translations become the front pages of the other languages (ADR 0020).
            ->where('locale', Locale::default()->value)
            ->orderBy('title')
            ->limit(self::MAX_PAGE_CHOICES)
            ->get(['id', 'type', 'title', 'status', 'published_at'])
            ->map(fn (Entry $page): array => [
                'value' => (int) $page->id,
                'label' => $page->isPublished() ? $page->title : $page->title.' ('.__('not published').')',
            ])
            ->values()
            ->all();
    }
}
