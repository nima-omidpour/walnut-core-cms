<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Requests;

use App\Core\Media\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * POST /media: one file in one multipart request. Larger files use the chunked upload endpoints.
 * Only the size is checked here; the name and content checks are UploadMedia's.
 */
final class UploadMediaRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.intdiv(UploadLimits::maxRequestFileBytes(), 1024)],
            'folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function upload(): UploadedFile
    {
        /** @var UploadedFile $file */
        $file = $this->file('file');

        return $file;
    }

    /**
     * @return array{folder_id: int|null, alt: string|null, caption: string|null}
     */
    public function details(): array
    {
        return [
            'folder_id' => $this->filled('folder_id') ? $this->integer('folder_id') : null,
            'alt' => $this->filled('alt') ? $this->string('alt')->toString() : null,
            'caption' => $this->filled('caption') ? $this->string('caption')->toString() : null,
        ];
    }
}
