<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\Api\Support\ItemRules;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT /taxonomies/{taxonomy}/terms/order: every term of the taxonomy with its parent and its
 * position among its siblings. ReorderTerms checks the tree as a whole.
 */
final class ReorderTermsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'terms' => ['present', 'list', 'max:5000'],
            ...ItemRules::upTo($this->input('terms'), 5000, [
                'terms.*' => ['array'],
                'terms.*.id' => ['required', 'integer', 'distinct'],
                'terms.*.parent_id' => ['present', 'nullable', 'integer'],
                'terms.*.position' => ['required', 'integer', 'min:0'],
            ]),
        ];
    }

    /**
     * @return list<array{id: int, parent_id: int|null, position: int}>
     */
    public function items(): array
    {
        /** @var list<array{id: mixed, parent_id: mixed, position: mixed}> $terms */
        $terms = $this->validated('terms');

        return array_map(fn (array $item): array => [
            'id' => (int) $item['id'],
            'parent_id' => $item['parent_id'] === null ? null : (int) $item['parent_id'],
            'position' => (int) $item['position'],
        ], $terms);
    }
}
