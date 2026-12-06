<?php

declare(strict_types=1);

namespace App\Core\Backups\Support;

use App\Core\Backups\Exceptions\BackupFailed;
use ZipArchive;

/**
 * The archive password from `BACKUP_ARCHIVE_PASSWORD` (docs/07 "Secrets, backups, logs"). It lives
 * only in `.env`, never inside a backup, and is never logged or shown.
 */
final class BackupPassword
{
    /**
     * @throws BackupFailed when it is missing or short, or this server cannot write AES-256 zips
     */
    public static function get(): string
    {
        $password = config('walnut.backups.password');
        $minimum = (int) config('walnut.backups.min_password_length', 16);

        if (! is_string($password) || $password === '') {
            throw BackupFailed::noPassword();
        }
        if (mb_strlen($password) < $minimum) {
            throw BackupFailed::weakPassword($minimum);
        }
        if (! class_exists(ZipArchive::class) || ! defined('ZipArchive::EM_AES_256')) {
            throw BackupFailed::noEncryption();
        }

        return $password;
    }

    public static function configured(): bool
    {
        try {
            self::get();

            return true;
        } catch (BackupFailed) {
            return false;
        }
    }
}
