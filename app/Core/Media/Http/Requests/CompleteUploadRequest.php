<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /media/uploads/{upload}/complete, optionally with the file's alt text and caption. */
final class CompleteUploadRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array{alt: string|null, caption: string|null}
     */
    public function details(): array
    {
        return [
            'alt' => $this->filled('alt') ? $this->string('alt')->toString() : null,
            'caption' => $this->filled('caption') ? $this->string('caption')->toString() : null,
        ];
    }
}
