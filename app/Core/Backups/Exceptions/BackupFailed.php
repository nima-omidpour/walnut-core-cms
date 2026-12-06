<?php

declare(strict_types=1);

namespace App\Core\Backups\Exceptions;

use RuntimeException;

/** A backup could not be made or stored. Messages never contain the archive password. */
final class BackupFailed extends RuntimeException
{
    public static function noPassword(): self
    {
        return new self('BACKUP_ARCHIVE_PASSWORD is not set in .env, so backups are switched off. Set a password of at least 16 characters.');
    }

    public static function weakPassword(int $minimum): self
    {
        return new self("BACKUP_ARCHIVE_PASSWORD is too short: use at least {$minimum} characters.");
    }

    public static function noEncryption(): self
    {
        return new self('This server\'s zip library cannot write AES-256 encrypted archives (it needs the PHP zip extension with libzip 1.2 or newer).');
    }

    public static function alreadyRunning(): self
    {
        return new self('Another backup is already running.');
    }

    public static function unsupportedDatabase(string $driver): self
    {
        return new self("Backups do not support the \"{$driver}\" database driver.");
    }

    public static function failed(string $step, string $reason = ''): self
    {
        return new self(trim("The backup failed while {$step}. {$reason}"));
    }
}
