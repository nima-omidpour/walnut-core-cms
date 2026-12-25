<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Jobs\RebuildSearchIndexJob;
use App\Core\Content\Models\ReusableBlock;
use App\Core\Content\Support\ContentActivity;
use App\Core\Content\Support\ReusableBlocks;
use App\Core\PageCache\PageCache;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes a reusable block (task 3.3). Entries refer to it by id, so a change shows on
 * every page that uses it: their rendered HTML and the guests' page cache are made stale.
 */
final class SaveReusableBlock
{
    public function __construct(
        private readonly PrepareLibraryContent $content,
        private readonly ReusableBlocks $library,
        private readonly PageCache $pages,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name?: string, content?: list<mixed>}  $data  validated input; a new item needs both
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $data, ?ReusableBlock $item = null): ReusableBlock
    {
        $item ??= new ReusableBlock(['created_by' => $actor->id, 'content' => []]);

        $changes = [];
        if (array_key_exists('content', $data)) {
            $prepared = $this->content->handle($data['content'], $item, $actor);
            $item->content = $prepared->blocks;
            $changes = $prepared->restrictedChanges;
        }
        if (array_key_exists('name', $data)) {
            $item->name = trim($data['name']);
        }
        $this->database->transaction(function () use ($item, $actor, $changes): void {
            $item->save();
            // Raw HTML in the library reaches every page that uses it (docs/07).
            ContentActivity::restrictedChanges($item, $actor, $changes);
        });

        $this->library->changed();
        $this->pages->flush();
        // Its text is part of the search text of the entries that use it (task 3.5).
        RebuildSearchIndexJob::dispatch(reusableOnly: true)->afterCommit();

        return $item;
    }
}
