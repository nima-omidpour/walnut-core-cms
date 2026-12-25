<?php

declare(strict_types=1);

namespace App\Core\Installer;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/**
 * Whether this site is installed, and the files the web installer keeps until it is (docs/07
 * "Installer"). All of them live in storage/app, which is never web-readable:
 *
 * - `installed.lock`: written when installation succeeds. While it exists every installer route
 *   answers 404. `php artisan installer:lock` writes it for sites set up by hand (development).
 * - `install-token.txt`: the one-time setup token, made on the first visit to /install. The owner
 *   reads it in cPanel File Manager, so a stranger who finds a fresh upload first cannot claim
 *   the site.
 * - `install.key`: the new APP_KEY, made up front so the installer's own session and CSRF cookies
 *   can be encrypted before any .env exists. The installer writes the same key to .env.
 *
 * Token and key are deleted when the installer locks itself.
 */
final class Installation
{
    public const LOCK_FILE = 'app/installed.lock';

    public const TOKEN_FILE = 'app/install-token.txt';

    public const KEY_FILE = 'app/install.key';

    private ?bool $installed = null;

    public function isInstalled(): bool
    {
        return $this->installed ??= is_file(storage_path(self::LOCK_FILE));
    }

    /** The setup token; made on first use. */
    public function token(): string
    {
        return $this->readOrCreate(self::TOKEN_FILE, static fn (): string => bin2hex(random_bytes(16)));
    }

    public function tokenMatches(#[\SensitiveParameter] string $given): bool
    {
        $given = trim($given);

        return $given !== '' && hash_equals($this->token(), $given);
    }

    /** The APP_KEY this installation will get; made on first use. */
    public function key(): string
    {
        return $this->readOrCreate(
            self::KEY_FILE,
            static fn (): string => 'base64:'.base64_encode(Encrypter::generateKey((string) config('app.cipher', 'aes-256-cbc'))),
        );
    }

    /**
     * Marks the site as installed and removes the token and key files.
     *
     * @throws RuntimeException when the lock file cannot be written
     */
    public function lock(): void
    {
        $path = storage_path(self::LOCK_FILE);
        $contents = json_encode([
            'installed_at' => now()->toIso8601String(),
            'version' => (string) config('walnut.version'),
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n";

        $this->ensureDirectory(dirname($path));

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException('The install lock file could not be written: '.$path);
        }

        @chmod($path, 0600);

        foreach ([self::TOKEN_FILE, self::KEY_FILE] as $file) {
            if (is_file(storage_path($file))) {
                @unlink(storage_path($file));
            }
        }

        $this->installed = true;
    }

    /**
     * Reads a secret file, or creates it with exclusive access so that two first requests at the
     * same moment cannot each write a different value.
     *
     * @param  callable(): string  $make
     *
     * @throws RuntimeException when storage is not writable
     */
    private function readOrCreate(string $file, callable $make): string
    {
        $path = storage_path($file);

        if (is_file($path)) {
            return $this->read($path);
        }

        $this->ensureDirectory(dirname($path));

        // Private from the moment it exists: a chmod afterwards leaves time to open it.
        $umask = umask(0077);
        try {
            $handle = @fopen($path, 'x');
        } finally {
            umask($umask);
        }
        if ($handle === false) {
            // Another request made it first, or the folder is not writable.
            if (is_file($path)) {
                return $this->read($path);
            }

            throw new RuntimeException('The installer cannot write to '.dirname($path));
        }

        $value = $make();
        fwrite($handle, $value."\n");
        fclose($handle);
        @chmod($path, 0600);

        return $value;
    }

    private function read(string $path): string
    {
        // The other request may still be writing; wait briefly for the value.
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $value = trim((string) @file_get_contents($path));
            if ($value !== '') {
                return $value;
            }

            usleep(50_000);
        }

        throw new RuntimeException('The installer file is empty: '.$path);
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
    }
}
