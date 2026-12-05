<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Blocks\BlockRenderer;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\EntryAutosave;
use App\Models\User;
use Illuminate\Support\HtmlString;

/**
 * What the preview shows: the viewer's autosaved copy of a published or scheduled entry when
 * they have one, otherwise the entry as saved. Rendered fresh every time, never from or into
 * the rendered-HTML cache, through the same sanitising renderer as the public site.
 */
final class BuildEntryPreview
{
    public function __construct(private readonly BlockRenderer $renderer) {}

    /**
     * @return array{title: string, excerpt: string|null, content: HtmlString, autosaved: bool}
     */
    public function handle(Entry $entry, User $viewer): array
    {
        $copy = AutosaveEntry::savesIntoEntry($entry) ? null : EntryAutosave::findFor($entry, $viewer);

        return [
            'title' => $copy !== null ? $copy->title : $entry->title,
            'excerpt' => $copy !== null ? $copy->excerpt : $entry->excerpt,
            'content' => $this->renderer->render($copy !== null ? ($copy->content ?? []) : ($entry->content ?? [])),
            'autosaved' => $copy !== null,
        ];
    }
}
