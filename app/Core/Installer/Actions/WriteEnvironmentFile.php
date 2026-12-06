<?php

declare(strict_types=1);

namespace App\Core\Installer\Actions;

use App\Core\Installer\Exceptions\InstallerException;
use Dotenv\Dotenv;
use Throwable;

/**
 * Writes .env from .env.example with the given values in place (docs/07 "Installer"): mode 0640,
 * written to a temporary file first and then renamed, so a half-written .env never exists. The
 * result is parsed again before it is saved; a value that would not read back exactly (an
 * unusual password, for example) stops the installer instead of breaking the site.
 */
final class WriteEnvironmentFile
{
    public const MODE = 0640;

    /**
     * @param  array<string, string>  $values  KEY => value
     * @return string|null the previous .env, to restore if a later step fails
     *
     * @throws InstallerException
     */
    public function handle(array $values): ?string
    {
        $template = @file_get_contents(base_path('.env.example'));
        if ($template === false) {
            throw InstallerException::environmentNotWritten(__('.env.example is missing'));
        }

        $contents = $this->build($template, $values);
        $this->assertReadsBack($contents, $values);

        $path = base_path('.env');
        $previous = is_file($path) ? (string) file_get_contents($path) : null;

        $this->write($path, $contents);

        return $previous;
    }

    /** Puts back the .env that existed before handle(), or removes the new one. */
    public function restore(?string $previous): void
    {
        $path = base_path('.env');

        if ($previous === null) {
            @unlink($path);

            return;
        }

        try {
            $this->write($path, $previous);
        } catch (InstallerException) {
            @unlink($path);
        }
    }

    /**
     * @param  array<string, string>  $values
     */
    public function build(string $template, array $values): string
    {
        $lines = preg_split('/\R/', $template) ?: [];
        $remaining = $values;

        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*([A-Z][A-Z0-9_]*)=/', $line, $matches) !== 1) {
                continue;
            }

            $key = $matches[1];
            if (! array_key_exists($key, $remaining)) {
                continue;
            }

            $lines[$index] = $key.'='.self::format($remaining[$key]);
            unset($remaining[$key]);
        }

        foreach ($remaining as $key => $value) {
            $lines[] = $key.'='.self::format($value);
        }

        return rtrim(implode("\n", $lines))."\n";
    }

    /** A value as phpdotenv reads it back unchanged. */
    public static function format(#[\SensitiveParameter] string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9_.:\/@+\-]+$/', $value) === 1) {
            return $value;
        }

        // Single quotes are literal: nothing is expanded or escaped.
        if (! str_contains($value, "'")) {
            return "'".$value."'";
        }

        return '"'.addcslashes($value, '"\\').'"';
    }

    /**
     * @param  array<string, string>  $values
     *
     * @throws InstallerException
     */
    private function assertReadsBack(string $contents, array $values): void
    {
        try {
            $parsed = Dotenv::parse($contents);
        } catch (Throwable) {
            throw InstallerException::environmentNotWritten(__('a value contains characters that cannot be stored; avoid ${ in passwords'));
        }

        foreach ($values as $key => $value) {
            if (($parsed[$key] ?? null) !== $value) {
                throw InstallerException::environmentNotWritten(__(':key contains characters that cannot be stored; avoid ${ in passwords', ['key' => $key]));
            }
        }
    }

    /**
     * @throws InstallerException
     */
    private function write(string $path, string $contents): void
    {
        $temporary = $path.'.'.bin2hex(random_bytes(4)).'.tmp';

        // Created with the final mode, so the file is never readable by others.
        $previousUmask = umask(0027);
        try {
            $written = @file_put_contents($temporary, $contents, LOCK_EX);
        } finally {
            umask($previousUmask);
        }

        if ($written === false) {
            throw InstallerException::environmentNotWritten(__('the app folder is not writable'));
        }

        @chmod($temporary, self::MODE);

        if (! @rename($temporary, $path)) {
            @unlink($temporary);

            throw InstallerException::environmentNotWritten(__('the file could not be replaced'));
        }

        @chmod($path, self::MODE);
    }
}
