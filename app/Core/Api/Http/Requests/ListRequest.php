<?php

declare(strict_types=1);

namespace App\Core\Api\Http\Requests;

use App\Core\Api\Support\Pagination;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for list endpoints. Validates paging and filter values. Which filter, sort and include
 * names exist is decided by the endpoint's QueryBuilder allow-lists, which reject anything else
 * with 400 "invalid_query".
 */
abstract class ListRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...Pagination::rules(),
            'filter' => ['sometimes', 'array'],
            'sort' => ['sometimes', 'string', 'max:100'],
            'include' => ['sometimes', 'string', 'max:200'],
            ...$this->filterRules(),
        ];
    }

    /**
     * Rules for the values of this endpoint's filters, e.g. `filter.search`.
     *
     * @return array<string, list<mixed>>
     */
    abstract protected function filterRules(): array;
}
