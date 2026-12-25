<?php

declare(strict_types=1);

namespace App\Core\Media\Support;

use Illuminate\Validation\ValidationException;

/**
 * The first gate for every upload (docs/07 "Uploads and media"). A file is accepted only when
 * its name is safe, its extension is on the allow-list, and the MIME type `finfo` detects in its
 * content is one the allow-list gives for that extension. The client's MIME type is never read.
 *
 * Name rules: no control characters or null bytes, no hidden files (`.htaccess`, `.user.ini`),
 * and no dangerous extension anywhere in the name: Apache treats every dot-separated part
 * after the first as an extension, so `shell.php.jpg` is refused, not just `shell.php`.
 */
final class MediaFileGuard
{
    /**
     * Refused whatever the allow-list says: server-side scripts, server and PHP config, HTML,
     * JavaScript and SVG (SVG stays blocked until a permissively licensed sanitiser exists,
     * docs/07).
     */
    public const ALWAYS_BLOCKED = [
        'php', 'pht', 'phtm', 'phtml', 'phps', 'phar', 'pgif',
        'shtml', 'shtm', 'stm', 'cgi', 'pl', 'pm', 'py', 'pyc', 'rb', 'sh', 'bash',
        'exe', 'com', 'bat', 'cmd', 'msi', 'dll', 'so',
        'asp', 'aspx', 'ashx', 'asmx', 'cer', 'jsp', 'jspx',
        'html', 'htm', 'xhtml', 'xht', 'hta', 'js', 'mjs', 'cjs', 'swf',
        'htaccess', 'htpasswd', 'ini',
        'svg', 'svgz',
    ];

    /** `php3` … `php8` and any later number. */
    private const BLOCKED_PATTERN = '/^php\d+$/';

    public const MAX_NAME_LENGTH = 255;

    /**
     * Checks an uploaded file's name before any bytes are kept (also used when a chunked upload
     * starts). Returns its extension, lower case.
     */
    public function checkName(string $originalName, string $field = 'file'): string
    {
        $name = $this->baseName($originalName);

        if ($name === '' || mb_strlen($name) > self::MAX_NAME_LENGTH) {
            $this->fail($field, __('The file name is empty or too long.'));
        }
        // Null bytes end the name in C functions; other control characters are dropped by some
        // filesystems and browsers, so `x.ph\tp` could become `x.php`.
        // Direction overrides and isolates (U+202A-202E, U+2066-2069) can disguise
        // `photo<RLO>gpj.exe` as `photoexe.jpg`. The zero-width non-joiner Persian uses is fine.
        if (preg_match('/[\x00-\x1F\x7F]|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $name) !== 0) {
            $this->fail($field, __('The file name contains characters that are not allowed.'));
        }
        if (str_starts_with($name, '.')) {
            $this->fail($field, __('Hidden files cannot be uploaded.'));
        }

        $parts = explode('.', mb_strtolower($name));
        if (count($parts) < 2) {
            $this->fail($field, __('The file has no extension.'));
        }

        array_shift($parts); // the name itself; every part after it counts as an extension
        foreach ($parts as $part) {
            // Windows drops trailing dots and spaces, so `shell.php .` would be `shell.php`.
            if ($this->isBlocked(trim($part, " \t."))) {
                $this->fail($field, __('This kind of file cannot be uploaded.'));
            }
        }

        $extension = trim((string) end($parts), " \t.");
        if ($extension === '' || ! array_key_exists($extension, $this->allowed())) {
            $this->fail($field, __('This kind of file cannot be uploaded.'));
        }

        return $extension;
    }

    /**
     * Checks the name and the content of a file on disk. Returns its extension and the MIME type
     * detected from its content.
     *
     * @return array{extension: string, mime: string}
     */
    public function check(string $path, string $originalName, string $field = 'file'): array
    {
        $extension = $this->checkName($originalName, $field);

        if (! is_file($path) || filesize($path) === 0) {
            $this->fail($field, __('The file is empty.'));
        }

        $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $mime = is_string($detected) ? mb_strtolower($detected) : '';
        $expected = array_map('mb_strtolower', $this->allowed()[$extension]);

        if ($mime === '' || ! in_array($mime, $expected, true)) {
            $this->fail($field, __('The file content does not match its extension.'));
        }

        return ['extension' => $extension, 'mime' => $mime];
    }

    /** The name the user gave, without any folder part a client may have sent. */
    public function baseName(string $originalName): string
    {
        $name = str_replace('\\', '/', $originalName);
        $slash = strrpos($name, '/');

        return trim($slash === false ? $name : substr($name, $slash + 1));
    }

    /**
     * A checked name cut to `$max` characters. Only the part before the extension is cut, and the
     * result is checked again: cutting `photo.html….jpg` in the wrong place would leave a name that
     * downloads as `photo.html`.
     */
    public function shortName(string $originalName, int $max = 250, string $field = 'file'): string
    {
        $name = $this->baseName($originalName);
        if (mb_strlen($name) > $max) {
            $dot = (int) mb_strrpos($name, '.');
            $end = mb_substr($name, $dot);
            $name = rtrim(mb_substr($name, 0, max(1, min($dot, $max - mb_strlen($end)))), ' .').$end;
        }
        $this->checkName($name, $field);

        return $name;
    }

    public function isBlocked(string $extension): bool
    {
        return in_array($extension, self::ALWAYS_BLOCKED, true)
            || preg_match(self::BLOCKED_PATTERN, $extension) === 1;
    }

    /**
     * The allow-list from config, minus anything always blocked.
     *
     * @return array<string, list<string>>
     */
    public function allowed(): array
    {
        /** @var array<string, list<string>> $configured */
        $configured = (array) config('walnut.media.allowed_extensions', []);
        $allowed = [];
        foreach ($configured as $extension => $mimes) {
            $extension = mb_strtolower((string) $extension);
            if (! $this->isBlocked($extension) && $mimes !== []) {
                $allowed[$extension] = $mimes;
            }
        }

        return $allowed;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
