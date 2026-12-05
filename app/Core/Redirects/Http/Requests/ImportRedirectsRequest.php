<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** POST /redirects/import: a CSV file (multipart `file`) of at most 1 MB. */
final class ImportRedirectsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:1024', 'mimes:csv,txt', 'extensions:csv,txt'],
        ];
    }

    public function csv(): UploadedFile
    {
        /** @var UploadedFile $file */
        $file = $this->file('file');

        return $file;
    }
}
