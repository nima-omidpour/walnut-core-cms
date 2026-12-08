<?php

declare(strict_types=1);

namespace App\Core\Backups\Actions;

use App\Core\Backups\Exceptions\BackupFailed;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use ZipArchive;

/**
 * Builds the backup zip: the database dump, every file of the media folder under `media/`, the
 * files visitors sent through forms under `form-attachments/`, and `manifest.json`. Every entry is AES-256 encrypted with the archive password. `.env` and the
 * APP_KEY are never included (docs/07: keep the key apart from the backup).
 *
 * File names inside a zip stay readable, only the contents are encrypted (a limit of the zip
 * format; ADR 0011). The archive is closed and reopened every `zip_batch` files, because
 * ZipArchive keeps every added file open until it is closed, and hosts allow about 1,000.
 */
final class BuildBackupArchive
{
    /**
     * @param  array<string, mixed>  $manifest  facts for the restore guide; no secrets
     * @return int the number of media files in the archive
     *
     * @throws BackupFailed
     */
    public function handle(string $zipPath, #[\SensitiveParameter] string $password, string $databaseFile, ?string $mediaRoot, array $manifest, ?string $attachmentsRoot = null): int
    {
        $batch = max(10, (int) config('walnut.backups.zip_batch', 200));

        $zip = $this->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $pending = 0;

        $add = function (string $source, string $name) use (&$zip, $zipPath, $password, $batch, &$pending): void {
            if (! $zip->addFile($source, $name) || ! $zip->setEncryptionName($name, ZipArchive::EM_AES_256, $password)) {
                throw BackupFailed::failed('adding a file to the archive');
            }

            if (++$pending >= $batch) {
                $this->close($zip);
                $zip = $this->open($zipPath, ZipArchive::CREATE);
                $pending = 0;
            }
        };

        $add($databaseFile, basename($databaseFile));

        $media = $this->addFolder($mediaRoot, 'media/', $add);
        $attachments = $this->addFolder($attachmentsRoot, 'form-attachments/', $add);

        $manifest['media_files'] = $media;
        $manifest['attachment_files'] = $attachments;
        $json = (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! $zip->addFromString('manifest.json', $json) || ! $zip->setEncryptionName('manifest.json', ZipArchive::EM_AES_256, $password)) {
            throw BackupFailed::failed('adding the manifest to the archive');
        }
        $this->close($zip);

        $this->verify($zipPath, $password, $media, $attachments);

        return $media;
    }

    /**
     * Adds every file of a folder on this server under the prefix.
     *
     * @param  \Closure(string, string): void  $add
     * @return int how many were added
     */
    private function addFolder(?string $folder, string $prefix, \Closure $add): int
    {
        if ($folder === null || ! is_dir($folder)) {
            return 0;
        }

        $root = rtrim(str_replace('\\', '/', (string) realpath($folder)), '/');
        $added = 0;

        /** @var iterable<SplFileInfo> $files */
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($files as $file) {
            // Never follow a link out of the folder; the folder's own rules and probe files
            // are rebuilt by the app, so they are not worth keeping.
            if ($file->isLink() || ! $file->isFile() || str_starts_with($file->getFilename(), '.') || str_starts_with($file->getFilename(), 'walnut-probe-')) {
                continue;
            }

            $relative = ltrim(substr(str_replace('\\', '/', (string) $file->getRealPath()), strlen($root)), '/');
            $add($file->getPathname(), $prefix.$relative);
            $added++;
        }

        return $added;
    }

    /** Reads the archive back with the password, so a backup that cannot be opened is never kept. */
    private function verify(string $zipPath, #[\SensitiveParameter] string $password, int $media, int $attachments): void
    {
        $zip = $this->open($zipPath, ZipArchive::RDONLY);
        $zip->setPassword($password);

        $manifest = $zip->getFromName('manifest.json');
        $decoded = is_string($manifest) ? json_decode($manifest, true) : null;
        $expected = $media + $attachments + 2;   // the database file and the manifest

        $ok = is_array($decoded) && ($decoded['media_files'] ?? null) === $media && $zip->numFiles === $expected;
        $zip->close();

        if (! $ok) {
            throw BackupFailed::failed('checking the archive', 'It could not be read back with the password.');
        }
    }

    private function open(string $path, int $flags): ZipArchive
    {
        $zip = new ZipArchive;
        $result = $zip->open($path, $flags);

        if ($result !== true) {
            throw BackupFailed::failed('opening the archive', 'Zip error '.$result.'.');
        }

        return $zip;
    }

    private function close(ZipArchive $zip): void
    {
        if (! $zip->close()) {
            throw BackupFailed::failed('writing the archive', 'Is there enough free disk space?');
        }
    }
}
