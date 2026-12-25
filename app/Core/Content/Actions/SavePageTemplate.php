<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Support\ContentActivity;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes a page template (task 3.3): a named group of blocks a new entry can start
 * from. Entries already made from it are not touched.
 */
final class SavePageTemplate
{
    public function __construct(
        private readonly PrepareLibraryContent $content,
        private readonly ConnectionInterface $database,
    ) {}

    /**
     * @param  array{name?: string, content?: list<mixed>}  $data  validated input; a new item needs both
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $data, ?PageTemplate $item = null): PageTemplate
    {
        $item ??= new PageTemplate(['created_by' => $actor->id, 'content' => []]);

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

        return $item;
    }
}
