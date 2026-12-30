<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\Api\Support\ItemRules;
use App\Core\Content\Models\Term;
use App\Core\Seo\Models\SeoMeta;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Field rules shared by creating and updating an entry. The template is a theme view name, so
 * only a plain dotted name is accepted (never a path).
 */
final class EntryRules
{
    /**
     * @param  array<mixed>  $input  the request's body, for the length of its lists
     * @return array<string, list<mixed>>
     */
    public static function fields(array $input): array
    {
        return [
            'slug' => ['nullable', 'string', 'max:190'],
            'content' => ['nullable', 'list', 'max:2000'],
            ...ItemRules::upTo($input['content'] ?? null, 2000, ['content.*' => ['array']]),
            'fields' => ['nullable', 'array', 'max:200'],
            // The type's own fields, checked by PrepareEntryFields. Without a rule for them Laravel
            // keeps only the key named below and drops the others without a word.
            ...ItemRules::upTo($input['fields'] ?? null, 200, ['fields.*' => ['nullable']]),
            // The featured image: a media id, picked in the editor (the media library, task 1.11).
            'fields.featured_image' => ['nullable', 'integer', 'min:1'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer'],
            'template' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9][a-z0-9_-]*(\.[a-z0-9][a-z0-9_-]*)*$/'],
            'terms' => ['nullable', 'list', 'max:100'],
            ...ItemRules::upTo($input['terms'] ?? null, 100, ['terms.*' => ['integer', 'distinct', self::termExists($input['terms'] ?? null)]]),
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
     * Fails for a term that does not exist. All of them are looked up in one query, the first time.
     */
    private static function termExists(mixed $terms): Closure
    {
        $known = null;

        return function (string $attribute, mixed $value, Closure $fail) use ($terms, &$known): void {
            $ids = array_filter(is_array($terms) ? $terms : [], fn (mixed $id): bool => is_int($id) || (is_string($id) && ctype_digit($id)));
            $known ??= Term::query()->whereKey(array_map('intval', array_values($ids)))->pluck('id')->flip();

            if (! is_scalar($value) || ! $known->has((int) $value)) {
                $fail('validation.exists')->translate();
            }
        };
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
