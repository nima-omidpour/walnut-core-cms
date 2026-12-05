<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaUpload;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finishes a chunked upload: every announced byte must have arrived, then the assembled file
 * goes through exactly the same checks as a one-request upload (UploadMedia). A file refused
 * there is deleted with its upload, since sending the same bytes again cannot succeed.
 */
final class CompleteChunkedUpload
{
    public function __construct(
        private readonly UploadMedia $upload,
        private readonly CancelChunkedUpload $cancel,
    ) {}

    /**
     * @param  array{alt?: string|null, caption?: string|null}  $details
     */
    public function handle(MediaUpload $upload, User $user, array $details = []): Media
    {
        try {
            // The row stays locked until the file is in the library, so a second "complete"
            // for the same upload waits, then finds the upload gone (404).
            return DB::transaction(function () use ($upload, $user, $details): Media {
                /** @var MediaUpload $locked */
                $locked = MediaUpload::query()->lockForUpdate()->findOrFail($upload->id);

                $path = $locked->absolutePartPath();
                clearstatcache(true, $path);
                if ($locked->received !== $locked->size || ! is_file($path) || filesize($path) !== $locked->size) {
                    throw new UploadNotComplete;
                }

                $media = $this->upload->handle($user, $path, $locked->original_name, [
                    ...$details,
                    'folder_id' => $locked->folder_id,
                ]);

                // The part file was moved into the library; only the row is left.
                $locked->delete();

                return $media;
            });
        } catch (UploadNotComplete) {
            throw ValidationException::withMessages(['file' => __('The upload is not complete yet.')]);
        } catch (ValidationException $refused) {
            // The content was refused: sending the same bytes again cannot succeed.
            $this->cancel->handle($upload);

            throw $refused;
        }
    }
}
