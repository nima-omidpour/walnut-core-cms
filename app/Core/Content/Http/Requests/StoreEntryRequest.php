<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\Content\Types\ContentType;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\Locale;
use App\Core\I18n\SiteLanguages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /entries. A new entry is always a draft; status changes have their own endpoints.
 * Fields not listed here are ignored, never mass-assigned.
 */
final class StoreEntryRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // A registered content type (task 3.2): page, post or one a module declares.
            'type' => ['required', 'string', Rule::in(app(ContentTypeRegistry::class)->names())],
            'locale' => ['sometimes', Rule::in(array_column(app(SiteLanguages::class)->enabled(), 'value'))],
            'title' => ['required', 'string', 'max:255'],
            ...array_map(fn (array $rules): array => ['sometimes', ...$rules], EntryRules::fields($this->all())),
        ];
    }

    public function type(): ContentType
    {
        return app(ContentTypeRegistry::class)->resolve($this->string('type')->toString());
    }

    /**
     * @return array{title: string, slug?: string|null, locale?: Locale|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}}
     */
    public function entryData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->safe()->except('type');

        if (isset($data['locale'])) {
            $data['locale'] = Locale::from((string) $data['locale']);
        }
        if (isset($data['parent_id'])) {
            $data['parent_id'] = (int) $data['parent_id'];
        }
        if (isset($data['terms']) && is_array($data['terms'])) {
            $data['terms'] = array_values(array_map('intval', $data['terms']));
        } else {
            unset($data['terms']);
        }

        $data = EntryRules::normalizeSeo($data);

        /** @var array{title: string, slug?: string|null, locale?: Locale|null, content?: list<array<string, mixed>>|null, fields?: array<string, mixed>|null, excerpt?: string|null, parent_id?: int|null, template?: string|null, terms?: list<int>, seo?: array{title?: string|null, description?: string|null, canonical?: string|null, robots?: string|null, og_image_id?: int|null}} $data */
        return $data;
    }
}
