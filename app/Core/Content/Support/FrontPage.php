<?php

declare(strict_types=1);

namespace App\Core\Content\Support;

use App\Core\Content\Models\Entry;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use App\Core\Settings\Groups\ReadingSettings;
use App\Core\Settings\SettingsManager;

/**
 * The page the reading settings show at `/`, and its translations, which are the front pages of
 * the other languages (`/ar`). Read once per request, and only on a site with several languages.
 */
final class FrontPage
{
    /** @var array{0: int, 1: array<string, int>}|null the setting it was read for, and page ids by language */
    private ?array $read = null;

    public function __construct(
        private readonly SettingsManager $settings,
        private readonly SiteLanguages $languages,
    ) {}

    /** The id of the front page in a language, published or not; null when there is none. */
    public function id(Locale $locale): ?int
    {
        return $this->ids()[$locale->value] ?? null;
    }

    public function is(int $entryId): bool
    {
        return in_array($entryId, $this->ids(), true);
    }

    /**
     * @return array<string, int>
     */
    private function ids(): array
    {
        $chosen = $this->settings->get(ReadingSettings::name(), 'front_page_id');
        if (! is_int($chosen)) {
            return [];
        }
        if ($this->read !== null && $this->read[0] === $chosen) {
            return $this->read[1];
        }

        $ids = [Locale::default()->value => $chosen];
        if ($this->languages->isMultilingual()) {
            $key = Entry::query()->whereKey($chosen)->value('translation_key');
            if ($key !== null) {
                $translations = Entry::query()->where('translation_key', $key)->whereKeyNot($chosen)->get(['id', 'locale']);
                foreach ($translations as $translation) {
                    $ids[$translation->locale->value] = (int) $translation->id;
                }
            }
        }
        $this->read = [$chosen, $ids];

        return $ids;
    }
}
