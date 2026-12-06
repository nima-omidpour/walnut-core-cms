<?php

declare(strict_types=1);

namespace App\Core\Installer\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A step of the installer could not be done. The message is shown to the person installing,
 * so it says what to fix and never contains a password.
 */
final class InstallerException extends RuntimeException
{
    public static function requirementsNotMet(): self
    {
        return new self(__('The server does not meet all requirements yet. Fix the items marked in red and try again.'));
    }

    public static function databaseUnreachable(Throwable $previous, int $code): self
    {
        $message = match ($code) {
            1045 => __('The database username or password is wrong.'),
            1044 => __('This database user has no access to the database. In cPanel, add the user to the database with all privileges.'),
            1049 => __('This database does not exist. Create it in cPanel first; its name usually starts with your cPanel username.'),
            2002, 2003, 2005, 2006 => __('The database server could not be reached. Check the host and port; on most shared hosts the host is "localhost".'),
            default => __('Could not connect to the database (error :code).', ['code' => $code]),
        };

        return new self($message, $code, $previous);
    }

    public static function databaseTooOld(string $version): self
    {
        return new self(__('This database server is too old (:version). Walnut needs MySQL 8.0 or MariaDB 10.6 or newer.', ['version' => $version]));
    }

    public static function environmentNotWritten(string $reason): self
    {
        return new self(__('The settings file (.env) could not be written: :reason', ['reason' => $reason]));
    }

    /**
     * @param  list<string>  $files
     */
    public static function filesExposed(array $files): self
    {
        return new self(__('These files can be downloaded from the web: :files. Point the domain\'s document root to the "public" folder (or move the app above public_html) and try again.', [
            'files' => implode('، ', $files),
        ]));
    }

    public static function selfTestUnreachable(): self
    {
        return new self(__('The installer could not request this site\'s own address to check that private files are hidden. Make sure the domain points to this server and try again.'));
    }

    public static function stepFailed(string $step, ?Throwable $previous = null): self
    {
        return new self(__('Installation stopped while :step. Details are in storage/logs/laravel.log. Fix the problem and run the installer again; finished steps are skipped safely.', [
            'step' => $step,
        ]), 0, $previous);
    }
}
