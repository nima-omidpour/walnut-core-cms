<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\Seo\Models\SeoMeta;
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
            // Search engine overrides (task 1.16); empty values mean "use the default".
            'seo' => ['nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:190'],
            'seo.description' => ['nullable', 'string', 'max:500'],
            'seo.canonical' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'seo.robots' => ['nullable', 'string', Rule::in(SeoMeta::ROBOTS)],
            // The social sharing image: a media id, like the featured image.
            'seo.og_image_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * The validated `seo` object with only the known keys, the image id as an integer.
     *
     * @param  array<string, mixed>  $data  validated input
     * @return array<string, mixed>
     */
    public static function normalizeSeo(array $data): array
    {
        if (! array_key_exists('seo', $data)) {
            return $data;
        }

        $seo = is_array($data['seo']) ? $data['seo'] : [];
        $seo = array_intersect_key($seo, array_flip([...SeoMeta::EDITABLE, 'og_image_id']));
        if (array_key_exists('og_image_id', $seo)) {
            $seo['og_image_id'] = $seo['og_image_id'] === null ? null : (int) $seo['og_image_id'];
        }
        $data['seo'] = $seo;

        return $data;
    }
}
