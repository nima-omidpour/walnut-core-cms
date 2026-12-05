<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Requests;

use App\Core\Api\Http\Requests\ListRequest;
use App\Core\Media\Enums\MediaKind;
use Illuminate\Validation\Rule;

/**
 * GET /media?filter[search]=لوگو&filter[folder]=3|root&filter[kind]=image&filter[uploaded_by]=2
 * &sort=-created_at&page[number]=1&page[size]=50
 * Filter and sort names are allow-listed in MediaController::index (unknown ones: 400).
 */
final class ListMediaRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'filter.folder' => ['sometimes', 'nullable', 'string', 'regex:/^(root|\d+)$/'],
            'filter.kind' => ['sometimes', 'nullable', Rule::enum(MediaKind::class)],
            'filter.uploaded_by' => ['sometimes', 'nullable', 'integer'],
            'filter.month' => ['sometimes', 'nullable', 'string', 'regex:/^1[2-5]\d\d-(0?[1-9]|1[0-2])$/'],
        ];
    }
}
