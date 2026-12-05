<?php

declare(strict_types=1);

namespace App\Core\Media\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /media/folders and PATCH /media/folders/{folder}; on update only the fields sent change. */
final class MediaFolderRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $sometimes = $this->isMethod('POST') ? [] : ['sometimes'];

        return [
            'name' => [...$sometimes, 'required', 'string', 'max:100'],
            'parent_id' => [...$sometimes, 'nullable', 'integer'],
        ];
    }

    /**
     * @return array{name?: string, parent_id?: int|null}
     */
    public function folderData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();
        $result = [];

        if (array_key_exists('name', $data)) {
            $result['name'] = (string) $data['name'];
        }
        if (array_key_exists('parent_id', $data)) {
            $result['parent_id'] = $data['parent_id'] === null ? null : (int) $data['parent_id'];
        }

        return $result;
    }
}
