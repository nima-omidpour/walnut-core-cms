<?php

declare(strict_types=1);

namespace App\Core\Site\Actions;

use App\Core\Content\Enums\EntryType;
use App\Core\Content\Models\Entry;
use App\Core\Settings\Groups\ReadingSettings;
use App\Core\Settings\SettingsManager;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The published page or post at a public address. Anything not published (draft, waiting for
 * review, scheduled, trashed) is a 404 (docs/07); previews use their own signed route.
 */
final class FindPublishedEntry
{
    public function __construct(private readonly SettingsManager $settings) {}

    public function handle(EntryType $type, string $slug): Entry
    {
        $entry = ListPublishedPosts::visible()
            ->ofType($type)
            ->where('slug', $slug)
            ->first();

        if ($entry === null) {
            throw new NotFoundHttpException;
        }

        return $entry;
    }

    /** The page chosen as the front page, when one is chosen and it is still published. */
    public function frontPage(): ?Entry
    {
        $id = $this->settings->get(ReadingSettings::name(), 'front_page_id');
        if (! is_int($id)) {
            return null;
        }

        return ListPublishedPosts::visible()->ofType(EntryType::Page)->whereKey($id)->first();
    }
}
