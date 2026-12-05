<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use App\Core\Media\Models\MediaUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Stores one chunk of a chunked upload. Chunks arrive in order (index 0, 1, ...); each is
 * exactly the upload's chunk size except the last, and the total never passes the announced
 * size, so the server, not the client, decides how much is stored (docs/07).
 *
 * Sending a chunk again is harmless: one already stored is acknowledged without being written
 * twice, so the client can retry a request whose answer it never got. The upload row is locked
 * while a chunk is written, and the part file is cut back to the stored length first, so a
 * write interrupted half way cannot leave stray bytes in it.
 */
final class AppendUploadChunk
{
    public function handle(MediaUpload $upload, int $index, UploadedFile $chunk): MediaUpload
    {
        return DB::transaction(function () use ($upload, $index, $chunk): MediaUpload {
            /** @var MediaUpload $locked */
            $locked = MediaUpload::query()->lockForUpdate()->findOrFail($upload->id);

            if ($locked->expiresAt()->isPast()) {
                throw ValidationException::withMessages(['chunk' => __('This upload has expired. Start it again.')]);
            }

            $expected = intdiv($locked->received, $locked->chunk_size);
            if ($index < $expected) {
                return $locked; // already stored
            }
            if ($index > $expected || $locked->received >= $locked->size) {
                throw ValidationException::withMessages(['index' => __('Chunks must be sent in order.')]);
            }

            $length = (int) $chunk->getSize();
            $remaining = $locked->size - $locked->received;
            $isLast = $length === $remaining;
            if ($length < 1 || $length > $locked->chunk_size || $length > $remaining || (! $isLast && $length !== $locked->chunk_size)) {
                throw ValidationException::withMessages(['chunk' => __('The chunk does not have the expected size.')]);
            }

            $this->append($locked, $chunk, $length);

            $locked->received += $length;
            $locked->save();

            return $locked;
        });
    }

    private function append(MediaUpload $upload, UploadedFile $chunk, int $length): void
    {
        $source = fopen((string) $chunk->getRealPath(), 'rb');
        $target = fopen($upload->absolutePartPath(), 'c+b');
        if ($source === false || $target === false) {
            throw new RuntimeException('The upload chunk could not be stored.');
        }

        try {
            ftruncate($target, $upload->received);
            fseek($target, $upload->received);
            $written = stream_copy_to_stream($source, $target, $length);
            fflush($target);
        } finally {
            fclose($source);
            fclose($target);
        }

        if ($written !== $length) {
            throw new RuntimeException('The upload chunk was not stored completely.');
        }
    }
}
