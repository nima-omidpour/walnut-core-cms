<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaFolder;
use Illuminate\Validation\ValidationException;

/**
 * Changes a file's display name, alt text, caption or folder. Only the keys given change; an
 * empty alt text or caption clears it. The file itself is never replaced.
 */
final class UpdateMedia
{
    /**
     * @param  array{name?: string, alt?: string|null, caption?: string|null, folder_id?: int|null}  $data
     */
    public function handle(Media $media, array $data): Media
    {
        if (array_key_exists('name', $data)) {
            $name = trim($data['name']);
            if ($name === '') {
                throw ValidationException::withMessages(['name' => __('Enter a name.')]);
            }
            $media->name = $name;
        }
        if (array_key_exists('alt', $data)) {
            $media->alt = $this->text($data['alt']);
        }
        if (array_key_exists('caption', $data)) {
            $media->caption = $this->text($data['caption']);
        }
        if (array_key_exists('folder_id', $data)) {
            $folderId = $data['folder_id'];
            if ($folderId !== null && ! MediaFolder::query()->whereKey($folderId)->exists()) {
                throw ValidationException::withMessages(['folder_id' => __('This folder does not exist.')]);
            }
            $media->folder_id = $folderId;
        }

        $media->save();

        return $media;
    }

    private function text(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
