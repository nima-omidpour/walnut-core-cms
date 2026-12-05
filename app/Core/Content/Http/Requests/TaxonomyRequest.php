<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /taxonomies (key, name, hierarchical) and PATCH /taxonomies/{taxonomy} (name only: the
 * key and nesting are fixed once created). The key is what themes and modules use, so it is a
 * short lower-case identifier.
 */
final class TaxonomyRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        if (! $this->isMethod('POST')) {
            return ['name' => ['required', 'string', 'max:100']];
        }

        return [
            'key' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_-]*$/', Rule::unique('taxonomies', 'key')],
            'name' => ['required', 'string', 'max:100'],
            'hierarchical' => ['required', 'boolean'],
        ];
    }
}
