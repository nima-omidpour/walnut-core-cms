<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST and PATCH of a reusable block or a page template (task 3.3). The blocks themselves are
 * checked against the block types by the action, so errors are keyed like an entry's
 * (`content.2.attrs.url`). On PATCH only the fields sent change.
 */
final class LibraryItemRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $sometimes = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$sometimes, 'string', 'max:100'],
            'content' => [$sometimes, 'array', 'max:2000'],
        ];
    }

    /**
     * @return array{name?: string, content?: list<mixed>}
     */
    public function item(): array
    {
        /** @var array{name?: string, content?: list<mixed>} $data */
        $data = $this->safe()->only(['name', 'content']);

        return $data;
    }
}
