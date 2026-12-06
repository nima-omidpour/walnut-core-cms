<?php

declare(strict_types=1);

namespace App\Core\Content\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /entries/{entry}/revisions/{revision}/restore. Send back the `updated_at` you loaded to
 * get a 409 instead of replacing someone else's save.
 */
final class RestoreRevisionRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['updated_at' => ['sometimes', 'nullable', 'date']];
    }

    public function updatedAt(): ?string
    {
        $value = $this->validated('updated_at');

        return is_string($value) && $value !== '' ? $value : null;
    }
}
