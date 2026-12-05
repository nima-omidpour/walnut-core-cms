<?php

declare(strict_types=1);

namespace App\Core\Redirects\Support;

use Illuminate\Http\Request;

/**
 * How redirect paths are written down and sent (task 1.17, docs/07).
 *
 * A "from" path is a path of this site, stored decoded (`/blog/نوشته`), with one leading slash,
 * without query, fragment or trailing slash; addresses of this site are reduced to their path.
 * A "to" is a path of this site (decoded, with an optional query or fragment) or an http(s)
 * address. Protocol-relative (`//host`), backslashes, control characters and every other scheme
 * (`javascript:`, `data:`, ...) are refused, so a redirect can never run script.
 */
final class RedirectPath
{
    public const MAX_FROM = 500;

    public const MAX_TO = 2048;

    /** The path to redirect from, or null when the input is not a path of this site (or is `/`). */
    public static function from(string $input): ?string
    {
        $value = self::ownPath(trim($input));
        if ($value === null) {
            return null;
        }

        $path = self::clean((string) preg_replace('/[?#].*$/s', '', $value));

        return $path === null || $path === '/' || mb_strlen($path) > self::MAX_FROM ? null : $path;
    }

    /** The target as stored, or null when it is neither a path of this site nor an http(s) address. */
    public static function to(string $input): ?string
    {
        $value = trim($input);
        if ($value === '' || strlen($value) > self::MAX_TO || preg_match('/[\x00-\x1F\x7F\x5C]/', $value) === 1) {
            return null;
        }

        $own = self::ownPath($value);
        if ($own === null) {
            return self::isHttpAddress($value) ? $value : null;
        }

        $cut = strcspn($own, '?#');
        $path = self::clean(substr($own, 0, $cut));

        return $path === null ? null : $path.substr($own, $cut);
    }

    /** The path of this site a stored target leads to (without its query), or null for another site. */
    public static function localKey(string $to): ?string
    {
        if (! str_starts_with($to, '/')) {
            return null;
        }

        return substr($to, 0, strcspn($to, '?#'));
    }

    /** The request's path in the stored form, or null if it cannot be one. */
    public static function ofRequest(Request $request): ?string
    {
        $path = self::clean('/'.ltrim($request->path(), '/'));

        return $path === null || mb_strlen($path) > self::MAX_FROM ? null : $path;
    }

    /**
     * The Location to send: paths of this site become absolute and encoded; the visitor's query
     * string is kept when the target has none of its own.
     */
    public static function location(string $to, string $query = ''): string
    {
        if (str_starts_with($to, '/')) {
            $cut = strcspn($to, '?#');
            $segments = array_map(rawurlencode(...), explode('/', substr($to, 0, $cut)));
            $location = url(implode('/', $segments)).self::encodeLoose(substr($to, $cut));
        } else {
            $location = self::encodeLoose($to);
        }

        if ($query !== '' && strcspn($location, '?#') === strlen($location)) {
            $location .= '?'.$query;
        }

        return $location;
    }

    /** Whether the value is an absolute http or https address with a host. */
    private static function isHttpAddress(string $value): bool
    {
        if (preg_match('#^https?://#i', $value) !== 1) {
            return false;
        }
        $parts = parse_url($value);

        return is_array($parts) && ($parts['host'] ?? '') !== '';
    }

    /**
     * A relative path as given, an address of this site reduced to its path (with query and
     * fragment), or null for anything else (another site, another scheme, `//host`).
     */
    private static function ownPath(string $value): ?string
    {
        if (preg_match('#^https?://#i', $value) === 1) {
            $parts = parse_url($value);
            $host = is_array($parts) ? strtolower($parts['host'] ?? '') : '';
            $ownHost = strtolower((string) parse_url(url('/'), PHP_URL_HOST));
            if ($host === '' || $host !== $ownHost) {
                return null;
            }
            $value = ($parts['path'] ?? '/')
                .(isset($parts['query']) ? '?'.$parts['query'] : '')
                .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
            if (! str_starts_with($value, '/')) {
                $value = '/'.$value;
            }
        }

        if (! str_starts_with($value, '/') || str_starts_with($value, '//') || str_contains($value, '\\')) {
            return null;
        }

        return $value;
    }

    /** Decodes a path and tidies its slashes; null if it is not valid UTF-8 or has control characters. */
    private static function clean(string $path): ?string
    {
        $decoded = rawurldecode($path);
        if (! mb_check_encoding($decoded, 'UTF-8') || preg_match('/[\x00-\x1F\x7F\x5C]/', $decoded) === 1) {
            return null;
        }

        $decoded = rtrim((string) preg_replace('#/{2,}#', '/', $decoded), '/');

        return $decoded === '' ? '/' : $decoded;
    }

    /** Percent-encodes bytes outside printable ASCII (Persian letters, spaces), leaving the rest. */
    private static function encodeLoose(string $value): string
    {
        return (string) preg_replace_callback('/[^\x21-\x7E]/', fn (array $match): string => rawurlencode($match[0]), $value);
    }
}
