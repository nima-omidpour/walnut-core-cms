<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use App\Core\Api\Http\Requests\ListRequest;
use App\Core\Content\Enums\EntryStatus;
use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\I18n\Locale;
use Illuminate\Validation\Rule;

/**
 * GET /entries?filter[type]=post&filter[status]=draft&filter[author]=3&filter[term]=7
 * &filter[published_after]=2026-01-01&filter[published_before]=2026-02-01&filter[search]=بیمه
 * &filter[locale]=fa&filter[trashed]=only&sort=-published_at&page[number]=1&page[size]=25
 * Filter and sort names are allow-listed in EntryController::index (unknown ones: 400).
 */
final class ListEntriesRequest extends ListRequest
{
    protected function filterRules(): array
    {
        return [
            'filter.search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'filter.type' => ['sometimes', 'nullable', Rule::in(app(ContentTypeRegistry::class)->names())],
            'filter.status' => ['sometimes', 'nullable', Rule::enum(EntryStatus::class)],
            'filter.locale' => ['sometimes', 'nullable', Rule::enum(Locale::class)],
            'filter.author' => ['sometimes', 'nullable', 'integer'],
            'filter.term' => ['sometimes', 'nullable', 'integer'],
            'filter.published_after' => ['sometimes', 'nullable', 'date'],
            'filter.published_before' => ['sometimes', 'nullable', 'date'],
            'filter.trashed' => ['sometimes', 'nullable', Rule::in(['only', 'with'])],
        ];
    }
}
