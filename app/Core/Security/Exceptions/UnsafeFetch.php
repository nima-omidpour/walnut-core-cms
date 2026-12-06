<?php

declare(strict_types=1);

namespace App\Core\Security\Exceptions;

use RuntimeException;

/**
 * SafeFetcher refused a URL or could not fetch it. The message names the URL without its query
 * string, which may carry a key.
 */
final class UnsafeFetch extends RuntimeException
{
    public static function notHttps(string $url): self
    {
        return new self('Only https:// URLs can be fetched: '.self::safe($url));
    }

    public static function refused(string $url, string $reason): self
    {
        return new self('This URL cannot be fetched ('.$reason.'): '.self::safe($url));
    }

    public static function privateAddress(string $url, string $ip): self
    {
        return new self('This URL points to a private or local address ('.$ip.'): '.self::safe($url));
    }

    public static function unresolvable(string $url): self
    {
        return new self('The host name could not be resolved: '.self::safe($url));
    }

    public static function tooManyRedirects(string $url): self
    {
        return new self('Too many redirects: '.self::safe($url));
    }

    public static function tooLarge(string $url, int $maxBytes): self
    {
        return new self('The response is larger than '.$maxBytes.' bytes: '.self::safe($url));
    }

    public static function failed(string $url, string $reason): self
    {
        return new self('The URL could not be fetched ('.$reason.'): '.self::safe($url));
    }

    private static function safe(string $url): string
    {
        $url = preg_replace('/[\x00-\x1f\x7f]/', '', $url) ?? '';
        $url = explode('?', explode('#', $url, 2)[0], 2)[0];

        return mb_strimwidth((string) preg_replace('#//[^/@]*@#', '//', $url), 0, 200, '…');
    }
}
