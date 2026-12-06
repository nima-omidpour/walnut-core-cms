<?php

declare(strict_types=1);

namespace App\Core\Security\Http;

/**
 * What SafeFetcher received: the final URL after redirects, the status, the headers (lower-case
 * names, every value) and the body, which is never larger than the cap the caller set.
 */
final readonly class FetchedResponse
{
    /**
     * @param  array<string, list<string>>  $headers
     */
    public function __construct(
        public string $url,
        public int $status,
        public array $headers,
        public string $body,
    ) {}

    public function successful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /** The last value of a header, or null. */
    public function header(string $name): ?string
    {
        $values = $this->headers[strtolower($name)] ?? [];

        return $values === [] ? null : $values[array_key_last($values)];
    }
}
