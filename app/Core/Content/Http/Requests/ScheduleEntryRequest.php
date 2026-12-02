<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * POST /entries/{entry}/schedule with `published_at`: an ISO 8601 time with its offset (the
 * admin sends UTC). It must be in the future.
 */
final class ScheduleEntryRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'published_at' => ['required', 'date', 'after:now'],
        ];
    }

    public function publishAt(): Carbon
    {
        return Carbon::parse($this->string('published_at')->toString())->utc();
    }
}
