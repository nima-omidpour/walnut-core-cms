<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Requests;

use App\Core\Media\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;

/** POST /media/uploads: announces a file that will arrive in chunks. */
final class StartUploadRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1', 'max:'.UploadLimits::maxFileBytes()],
            'folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
        ];
    }
}
