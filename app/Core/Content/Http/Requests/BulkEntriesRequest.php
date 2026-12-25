<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\Api\Support\ItemRules;
use App\Core\Content\Actions\ApplyBulkEntryAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /entries/bulk with `{ action, ids }` (docs/04). Up to 100 entries at a time.
 */
final class BulkEntriesRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(array_keys(ApplyBulkEntryAction::ACTIONS))],
            'ids' => ['required', 'list', 'min:1', 'max:100'],
            ...ItemRules::upTo($this->input('ids'), 100, ['ids.*' => ['integer', 'distinct']]),
        ];
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        /** @var list<int|string> $ids */
        $ids = $this->validated('ids');

        return array_map('intval', $ids);
    }
}
