<?php

declare(strict_types=1);

namespace App\Core\System\Actions;

use App\Core\Security\Logging\RedactSensitiveData;
use App\Core\System\Data\LogData;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The end of a log file for the system screen (task 3.10). Only `*.log` files directly in
 * storage/logs can be named; links that lead elsewhere are ignored. At most the last 512 KB and
 * 500 lines are returned, each passed through the log redaction again, so lines written before a
 * rule existed (or not through our logger) are covered too.
 */
final class ReadLog
{
    private const NAME = '/^[A-Za-z0-9][A-Za-z0-9._-]*\.log$/';

    private const MAX_BYTES = 512 * 1024;

    private const MAX_LINES = 500;

    private const MAX_LINE_LENGTH = 2000;

    public function handle(?string $file): LogData
    {
        $files = $this->files();

        if ($file === null) {
            $file = array_key_first($files);
        } elseif (! isset($files[$file])) {
            throw new NotFoundHttpException;
        }

        if ($file === null) {
            return new LogData(null, [], [], false);
        }

        [$lines, $truncated] = $this->tail($files[$file]);

        return new LogData($file, array_keys($files), $lines, $truncated);
    }

    /**
     * @return array<string, string> name => path, newest first
     */
    private function files(): array
    {
        $folder = realpath(storage_path('logs'));
        if ($folder === false) {
            return [];
        }

        $files = [];
        foreach (glob($folder.DIRECTORY_SEPARATOR.'*.log') ?: [] as $path) {
            $name = basename($path);
            $real = realpath($path);
            if (preg_match(self::NAME, $name) === 1 && $real !== false && dirname($real) === $folder && is_file($real)) {
                $files[$name] = $real;
            }
        }

        uasort($files, fn (string $a, string $b): int => (int) filemtime($b) <=> (int) filemtime($a));

        return $files;
    }

    /**
     * @return array{list<string>, bool}
     */
    private function tail(string $path): array
    {
        $size = (int) filesize($path);
        $start = max(0, $size - self::MAX_BYTES);
        $text = (string) file_get_contents($path, false, null, $start);

        $lines = explode("\n", rtrim($text, "\r\n"));
        if ($start > 0) {
            // The first line is cut in the middle, possibly through a secret: leave it out.
            array_shift($lines);
        }
        $truncated = $start > 0 || count($lines) > self::MAX_LINES;
        $lines = array_slice($lines, -self::MAX_LINES);

        return [
            $text === '' ? [] : array_map($this->clean(...), $lines),
            $truncated,
        ];
    }

    private function clean(string $line): string
    {
        // Redact the whole line before shortening it; mb_scrub keeps the JSON answer valid.
        $line = RedactSensitiveData::redactText(mb_scrub(rtrim($line, "\r"), 'UTF-8'));

        return mb_strlen($line) > self::MAX_LINE_LENGTH ? mb_substr($line, 0, self::MAX_LINE_LENGTH).'…' : $line;
    }
}
