<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** PATCH /media/{media}: only the fields sent change. */
final class UpdateMediaRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:190'],
            'alt' => ['sometimes', 'nullable', 'string', 'max:255'],
            'caption' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'folder_id' => ['sometimes', 'nullable', 'integer', 'exists:media_folders,id'],
        ];
    }

    /**
     * @return array{name?: string, alt?: string|null, caption?: string|null, folder_id?: int|null}
     */
    public function mediaData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();
        $result = [];

        if (array_key_exists('name', $data)) {
            $result['name'] = (string) $data['name'];
        }
        foreach (['alt', 'caption'] as $key) {
            if (array_key_exists($key, $data)) {
                $result[$key] = $data[$key] === null ? null : (string) $data[$key];
            }
        }
        if (array_key_exists('folder_id', $data)) {
            $result['folder_id'] = $data['folder_id'] === null ? null : (int) $data['folder_id'];
        }

        return $result;
    }
}
