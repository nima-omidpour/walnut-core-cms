<?php

declare(strict_types=1);

namespace App\Core\Backups\Http\Controllers;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Backups\Actions\ListBackups;
use App\Core\Backups\Data\BackupsData;
use App\Core\Backups\Exceptions\BackupFailed;
use App\Core\Backups\Jobs\RunBackupJob;
use App\Core\Backups\Support\BackupPassword;
use App\Core\Backups\Support\BackupStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The backups screen's API (docs/04, task 2.7). Authorised by `can:` middleware (BackupPolicy).
 * A file is downloaded in two steps: a password-confirmed POST returns a link signed for two
 * minutes and for the asking user, and that link serves the file (and is logged).
 */
final class BackupController
{
    public function index(ListBackups $list): JsonResponse
    {
        $last = BackupStatus::last();
        $offsite = config('walnut.backups.offsite_disk');

        $data = new BackupsData(
            configured: BackupPassword::configured(),
            offsite_disk: is_string($offsite) && $offsite !== '' ? $offsite : null,
            keep: max(1, (int) config('walnut.backups.keep', 14)),
            last_status: $last['status'] ?? null,
            last_at: $last === null ? null : CarbonImmutable::createFromTimestampUTC($last['at'])->toIso8601String(),
            last_error: $last['error'] ?? null,
            last_offsite: $last['offsite'] ?? null,
            backups: $list->handle(),
        );

        return new JsonResponse(['data' => $data->toArray()]);
    }

    /** "Back up now": queued, because a backup takes longer than a web request may. */
    public function store(Request $request): JsonResponse
    {
        try {
            BackupPassword::get();
        } catch (BackupFailed $e) {
            throw ValidationException::withMessages(['backup' => [$e->getMessage()]]);
        }

        /** @var User $user */
        $user = $request->user();
        RunBackupJob::dispatch($user->id);

        return new JsonResponse(['data' => ['queued' => true]], 202);
    }

    public function link(Request $request, string $file): JsonResponse
    {
        $this->assertExists($file);

        /** @var User $user */
        $user = $request->user();

        $url = URL::temporarySignedRoute('admin.api.backups.download', now()->addMinutes(2), [
            'file' => $file,
            'user' => $user->id,
        ]);

        return new JsonResponse(['data' => ['url' => $url]]);
    }

    public function download(Request $request, string $file): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        // The link was made for one user and works for nobody else, even signed in.
        abort_unless((int) $request->query('user') === $user->id, 403);
        $this->assertExists($file);

        ActivityLog::record(ActivityLog::SYSTEM, 'backup_downloaded', null, $file, [], $user);

        return Storage::disk($this->disk())->download($file, $file, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function assertExists(string $file): void
    {
        abort_unless(ListBackups::isBackupName($file) && Storage::disk($this->disk())->exists($file), 404);
    }

    private function disk(): string
    {
        return (string) config('walnut.backups.disk', 'backups');
    }
}
