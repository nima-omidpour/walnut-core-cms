<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /forms/{form}/submissions/bulk with `{ action: "delete" | "mark_read", ids }`. */
final class BulkSubmissionsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:delete,mark_read'],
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
