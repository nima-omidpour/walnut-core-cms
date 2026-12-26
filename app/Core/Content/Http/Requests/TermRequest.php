<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\I18n\Locale;
use App\Core\Seo\Models\SeoMeta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /taxonomies/{taxonomy}/terms and PATCH /terms/{term}. On update only the fields sent
 * change. The canonical address accepts only http and https URLs (docs/07); robots is one of
 * an allow-list, or null for the default (index, follow).
 */
final class TermRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $sometimes = $creating ? [] : ['sometimes'];

        return [
            'name' => [...$sometimes, 'required', 'string', 'max:190'],
            'slug' => [...$sometimes, 'nullable', 'string', 'max:190'],
            'description' => [...$sometimes, 'nullable', 'string', 'max:2000'],
            'parent_id' => [...$sometimes, 'nullable', 'integer'],
            'translations' => ['sometimes', 'array', 'list', 'max:'.count(Locale::additional())],
            'translations.*.locale' => ['required', 'distinct', Rule::in(array_column(Locale::additional(), 'value'))],
            'translations.*.name' => ['nullable', 'string', 'max:190'],
            'translations.*.slug' => ['nullable', 'string', 'max:190'],
            'translations.*.description' => ['nullable', 'string', 'max:2000'],
            'seo' => [...$sometimes, 'nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:190'],
            'seo.description' => ['nullable', 'string', 'max:500'],
            'seo.canonical' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'seo.robots' => ['nullable', 'string', Rule::in(SeoMeta::ROBOTS)],
        ];
    }

    /**
     * @return array{name?: string, slug?: string|null, description?: string|null, parent_id?: int|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null}, translations?: list<array{locale: Locale, name: string|null, slug?: string|null, description?: string|null}>}
     */
    public function termData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        if (array_key_exists('parent_id', $data)) {
            $data['parent_id'] = $data['parent_id'] === null ? null : (int) $data['parent_id'];
        }
        if (is_array($data['translations'] ?? null)) {
            $data['translations'] = array_map(fn (array $item): array => [
                'locale' => Locale::from((string) $item['locale']),
                'name' => $item['name'] ?? null,
                'slug' => $item['slug'] ?? null,
                'description' => $item['description'] ?? null,
            ], array_values($data['translations']));
        }
        if (array_key_exists('seo', $data)) {
            $seo = is_array($data['seo']) ? $data['seo'] : [];
            $data['seo'] = array_intersect_key($seo, array_flip(SeoMeta::EDITABLE));
        }

        /** @var array{name?: string, slug?: string|null, description?: string|null, parent_id?: int|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null}, translations?: list<array{locale: Locale, name: string|null, slug?: string|null, description?: string|null}>} $data */
        return $data;
    }
}
