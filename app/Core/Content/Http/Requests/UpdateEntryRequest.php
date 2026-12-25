<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PATCH /entries/{entry}. Only the fields sent change. Type, language and status cannot be
 * changed here (unknown fields are ignored). Send back the `updated_at` you loaded to get a 409
 * instead of overwriting someone else's save.
 */
final class UpdateEntryRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            ...array_map(fn (array $rules): array => ['sometimes', ...$rules], EntryRules::fields($this->all())),
            'updated_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * @return array{title?: string, slug?: string|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}, updated_at?: string|null}
     */
    public function entryData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();

        if (array_key_exists('parent_id', $data) && $data['parent_id'] !== null) {
            $data['parent_id'] = (int) $data['parent_id'];
        }
        if (array_key_exists('terms', $data)) {
            $data['terms'] = is_array($data['terms']) ? array_values(array_map('intval', $data['terms'])) : [];
        }

        $data = EntryRules::normalizeSeo($data);

        /** @var array{title?: string, slug?: string|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>|null, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}, updated_at?: string|null} $data */
        return $data;
    }
}
