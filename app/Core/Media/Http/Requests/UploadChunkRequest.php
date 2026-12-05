<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Requests;

use App\Core\Media\Support\UploadLimits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** POST /media/uploads/{upload}/chunks: one chunk, as multipart `chunk` with its `index`. */
final class UploadChunkRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'index' => ['required', 'integer', 'min:0'],
            // The exact size is checked against the upload by AppendUploadChunk.
            'chunk' => ['required', 'file', 'max:'.(intdiv(UploadLimits::chunkBytes(), 1024) + 1)],
        ];
    }

    public function chunk(): UploadedFile
    {
        /** @var UploadedFile $file */
        $file = $this->file('chunk');

        return $file;
    }
}
