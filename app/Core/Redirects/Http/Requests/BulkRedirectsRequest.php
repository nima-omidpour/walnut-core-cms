<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /redirects/bulk with `{ action: "delete", ids }` (at most 100 ids, as a list page). */
final class BulkRedirectsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:delete'],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'min:1'],
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        /** @var list<int|string> $ids */
        $ids = $this->validated('ids');

        return array_values(array_unique(array_map('intval', $ids)));
    }
}
