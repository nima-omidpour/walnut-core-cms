<?php

declare(strict_types=1);

namespace App\Core\Redirects\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\I18n\Digits;
use App\Core\Redirects\Data\RedirectImportProblemData;
use App\Core\Redirects\Data\RedirectImportResultData;
use App\Core\Redirects\Models\NotFoundLog;
use App\Core\Redirects\Models\Redirect;
use App\Core\Redirects\Support\RedirectIndex;
use App\Core\Redirects\Support\RedirectPath;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Imports redirects from a CSV file (task 1.17): columns `from`, `to` and an optional `status`
 * (301 or 302, default 301); a header row is optional; commas or semicolons; UTF-8 (a BOM is
 * fine). A row whose `from` already has a redirect overwrites it. Rows that fail the same checks
 * as a single save (docs/07) are skipped and reported by line number. Everything is checked in
 * memory against all redirects (RedirectIndex), then written in a few batched queries. Every
 * redirect that is new or leads somewhere else is written to the activity log.
 */
final class ImportRedirects
{
    public const MAX_ROWS = 5000;

    /** Problems listed in the answer; the count covers the rest. */
    public const MAX_REPORTED = 100;

    private const HEADER_WORDS = ['from', 'from_path', 'source', 'old', 'از', 'مبدا', 'مبدأ'];

    public function __construct(private readonly ConnectionInterface $database) {}

    /**
     * @throws ValidationException
     */
    public function handle(UploadedFile $file): RedirectImportResultData
    {
        $rows = $this->read($file);
        $index = RedirectIndex::all();
        /** @var array<string, array{to: string, status: int}> $writes */
        $writes = [];
        $created = 0;
        $updated = 0;
        $skipped = 0;
        $problems = [];

        foreach ($rows as [$line, $cells]) {
            $problem = null;
            $from = RedirectPath::from($cells[0] ?? '');
            $to = RedirectPath::to($cells[1] ?? '');
            $statusText = trim(Digits::toLatin($cells[2] ?? ''));
            $status = $statusText === '' ? 301 : (ctype_digit($statusText) ? (int) $statusText : 0);

            if (! mb_check_encoding(implode('', $cells), 'UTF-8')) {
                $problem = __('The file is not UTF-8. Save it as "CSV UTF-8" and try again.');
            } elseif ($from === null) {
                $problem = __('Enter a path of this site, such as /old-page. The home page cannot be redirected.');
            } elseif ($to === null) {
                $problem = __('Enter a path of this site starting with / or an address starting with http:// or https://.');
            } elseif (! in_array($status, Redirect::STATUS_CODES, true)) {
                $problem = __('The status must be 301 or 302.');
            } else {
                $found = $index->problems($from, $to, $from);
                $problem = $found === [] ? null : (string) reset($found);
            }

            if ($problem !== null) {
                $skipped++;
                if (count($problems) < self::MAX_REPORTED) {
                    $problems[] = new RedirectImportProblemData($line, (string) $problem);
                }

                continue;
            }

            $index->has($from) ? $updated++ : $created++;
            $index->put($from, $to);
            $writes[$from] = ['to' => $to, 'status' => $status];
        }

        $this->write($writes);

        return new RedirectImportResultData($created, $updated, $skipped, $problems);
    }

    /**
     * The non-empty rows with their line numbers, without a header row.
     *
     * @return list<array{0: int, 1: list<string>}>
     *
     * @throws ValidationException
     */
    private function read(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => __('The file could not be read.')]);
        }

        $first = (string) fgets($handle);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];
        $line = 0;
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            $cells = array_map(fn (mixed $cell): string => trim((string) $cell), $row);
            if ($line === 1) {
                $cells[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $cells[0]);
                if (in_array(mb_strtolower($cells[0]), self::HEADER_WORDS, true)) {
                    continue;
                }
            }
            if (implode('', $cells) === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                throw ValidationException::withMessages([
                    'file' => __('The file has more than :max rows. Split it into smaller files.', ['max' => self::MAX_ROWS]),
                ]);
            }
            $rows[] = [$line, $cells];
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param  array<string, array{to: string, status: int}>  $writes
     */
    private function write(array $writes): void
    {
        if ($writes === []) {
            return;
        }

        $this->database->transaction(function () use ($writes): void {
            $now = now();
            foreach (array_chunk($writes, 500, true) as $chunk) {
                $froms = array_map('strval', array_keys($chunk));
                $before = Redirect::query()->whereIn('from_path', $froms)->lockForUpdate()->get()->keyBy('from_path');

                $rows = [];
                foreach ($chunk as $from => $write) {
                    $rows[] = [
                        'from_path' => (string) $from,
                        'to_path' => $write['to'],
                        'status_code' => $write['status'],
                        'hits' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                Redirect::query()->upsert($rows, ['from_path'], ['to_path', 'status_code', 'updated_at']);
                NotFoundLog::query()->whereIn('path', $froms)->delete();

                foreach (Redirect::query()->whereIn('from_path', $froms)->get() as $redirect) {
                    $old = $before->get($redirect->from_path);
                    $changes = ActivityLog::diff(
                        $old === null ? [] : ['to_path' => $old->to_path, 'status_code' => $old->status_code],
                        ['to_path' => $redirect->to_path, 'status_code' => $redirect->status_code],
                    );
                    if ($changes !== []) {
                        ActivityLog::record(ActivityLog::REDIRECTS, $old === null ? 'created' : 'updated', $redirect, $redirect->from_path, $changes);
                    }
                }
            }
        });
    }
}
