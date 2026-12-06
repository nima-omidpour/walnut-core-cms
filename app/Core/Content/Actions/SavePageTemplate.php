<?php

declare(strict_types=1);

namespace App\Core\Content\Actions;

use App\Core\Content\Models\PageTemplate;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes a page template (task 3.3): a named group of blocks a new entry can start
 * from. Entries already made from it are not touched.
 */
final class SavePageTemplate
{
    public function __construct(private readonly PrepareLibraryContent $content) {}

    /**
     * @param  array{name?: string, content?: list<mixed>}  $data  validated input; a new item needs both
     *
     * @throws ValidationException
     */
    public function handle(User $actor, array $data, ?PageTemplate $item = null): PageTemplate
    {
        $item ??= new PageTemplate(['created_by' => $actor->id, 'content' => []]);

        if (array_key_exists('content', $data)) {
            $item->content = $this->content->handle($data['content'], $item->content, $actor, reusable: false);
        }
        if (array_key_exists('name', $data)) {
            $item->name = trim($data['name']);
        }
        $item->save();

        return $item;
    }
}
