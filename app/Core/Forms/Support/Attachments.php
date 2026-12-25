<?php

declare(strict_types=1);

namespace App\Core\Forms\Support;

use App\Core\Forms\Data\FormFieldData;
use App\Core\Forms\Models\FormSubmission;
use App\Core\Media\Support\ImageSanitizer;
use App\Core\Media\Support\MediaFileGuard;
use App\Core\Media\Support\StorageRoom;
use App\Core\Media\Support\UploadLimits;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Files sent with a form. They pass the same checks as the media library (docs/07: safe name,
 * extension on the allow-list, content matching it, images re-encoded), but are kept on the
 * private disk under random names and only leave it through an authorised download.
 */
final class Attachments
{
    public const DISK = 'local';

    public const FOLDER = 'form-attachments';

    public function __construct(
        private readonly MediaFileGuard $guard,
        private readonly ImageSanitizer $images,
    ) {}

    /** The largest file this field takes on this server, in bytes. */
    public static function maxBytes(FormFieldData $field): int
    {
        $megabytes = min(FormFieldData::MAX_FILE_MB, max(1, $field->max_size_mb ?? FormFieldData::DEFAULT_FILE_MB));

        return min($megabytes * 1024 * 1024, UploadLimits::maxRequestFileBytes());
    }

    /**
     * Checks a file without keeping it. Images are rewritten in place, which strips their EXIF
     * and location data.
     *
     * @return array{extension: string, mime: string, name: string}
     *
     * @throws ValidationException keyed by the field's name
     */
    public function check(FormFieldData $field, UploadedFile $file): array
    {
        $limit = self::maxBytes($field);
        if (! $file->isValid() || $file->getSize() > $limit) {
            $this->fail($field, __('The file is larger than :size MB.', ['size' => max(1, intdiv($limit, 1024 * 1024))]));
        }

        $original = $file->getClientOriginalName();
        $path = $file->getPathname();
        ['extension' => $extension, 'mime' => $mime] = $this->guard->check($path, $original, $field->name);

        if (! in_array($extension, $field->fileExtensions(), true)) {
            $this->fail($field, __('Only these files are accepted: :types', ['types' => implode(', ', $field->fileExtensions())]));
        }

        if ($this->images->handles($extension)) {
            $this->images->sanitize($path, $extension, $field->name);
        }

        return ['extension' => $extension, 'mime' => $mime, 'name' => $this->guard->shortName($original, field: $field->name)];
    }

    /**
     * Whether these files still fit in what all forms together may keep
     * (`walnut.forms.max_attachments_mb`), and on the disk. Visitors are anonymous, so a limit per
     * address alone does not bound what they can leave here.
     */
    public function hasRoomFor(int $bytes): bool
    {
        $limit = max(0, (int) config('walnut.forms.max_attachments_mb', 1024)) * 1024 * 1024;

        return ($limit === 0 || (int) FormSubmission::query()->sum('files_size') + $bytes <= $limit)
            && StorageRoom::diskHasRoom($bytes);
    }

    /**
     * Keeps a checked file.
     *
     * @param  array{extension: string, mime: string, name: string}  $checked
     * @return array{label: string, name: string, path: string, mime: string, size: int}
     */
    public function store(FormFieldData $field, UploadedFile $file, array $checked): array
    {
        $folder = self::FOLDER.'/'.now()->format('Y-m');
        $path = $this->disk()->putFileAs($folder, $file, Str::lower((string) Str::ulid()).'.'.$checked['extension']);

        if ($path === false) {
            throw new RuntimeException('A form attachment could not be saved.');
        }

        return [
            'label' => $field->label,
            'name' => $checked['name'],
            'path' => $path,
            'mime' => $checked['mime'],
            'size' => $this->disk()->size($path),
        ];
    }

    public function delete(FormSubmission $submission): void
    {
        $this->deletePaths(array_column($submission->files ?? [], 'path'));
    }

    /** @param  list<string>  $paths */
    public function deletePaths(array $paths): void
    {
        if ($paths !== []) {
            $this->disk()->delete($paths);
        }
    }

    public function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }

    private function fail(FormFieldData $field, string $message): never
    {
        throw ValidationException::withMessages([$field->name => $message]);
    }
}
