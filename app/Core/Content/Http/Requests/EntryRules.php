<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Field rules shared by creating and updating an entry. The template is a theme view name, so
 * only a plain dotted name is accepted (never a path).
 */
final class EntryRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function fields(): array
    {
        return [
            'slug' => ['nullable', 'string', 'max:190'],
            'content' => ['nullable', 'list', 'max:2000'],
            'content.*' => ['array'],
            'fields' => ['nullable', 'array', 'max:200'],
            // The featured image: a media id, picked in the editor (the media library, task 1.11).
            'fields.featured_image' => ['nullable', 'integer', 'min:1'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer'],
            'template' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9_-]*(\.[a-z0-9][a-z0-9_-]*)*$/'],
            'terms' => ['nullable', 'list', 'max:100'],
            'terms.*' => ['integer', 'distinct', Rule::exists('terms', 'id')],
        ];
    }
}
