<?php

declare(strict_types=1);

namespace App\Core\Security\Http;

use App\Core\Security\Exceptions\UnsafeFetch;

/**
 * The one way the app fetches a URL that a user, a plugin or a remote server chose: oEmbed,
 * "import image from URL", the updater, plugin and theme downloads, the translation service
 * (docs/07 "Server-side fetching", task 2.5). It stops server-side request forgery, where a fetch is pointed at the
 * server's own network (`https://127.0.0.1`, `169.254.169.254`, a router on 192.168.x.x):
 *
 * - HTTPS on port 443 only, no user name or password in the URL;
 * - the host name is resolved first, and every address it resolves to must be a public one
 *   (no private, loopback, link-local, carrier-grade NAT, reserved or multicast range, IPv4
 *   addresses hidden in IPv6 included); curl then connects to that checked address only
 *   (CURLOPT_RESOLVE), so a second DNS answer cannot swap it ("DNS rebinding");
 * - redirects are followed by hand, at most three, each one checked the same way;
 * - 10-second timeout (a POST may ask for longer), a size cap enforced while the body arrives (also after decompression),
 *   no proxy from the environment, certificates verified.
 *
 * Never fetch the site's own address through this class: loopback is refused on purpose. The
 * media probe and the installer self-test call their own APP_URL with the plain HTTP client.
 */
final class SafeFetcher
{
    public const TIMEOUT_SECONDS = 10;

    public const CONNECT_TIMEOUT_SECONDS = 5;

    public const MAX_BYTES = 10 * 1024 * 1024;

    public const MAX_REDIRECTS = 3;

    private const REDIRECT_STATUSES = [301, 302, 303, 307, 308];

    /**
     * @param  int  $maxBytes  refuse bodies larger than this
     * @param  array<string, string>  $headers  extra request headers
     *
     * @throws UnsafeFetch when the URL is not allowed, the fetch fails or the body is too large
     */
    public function get(string $url, int $maxBytes = self::MAX_BYTES, array $headers = []): FetchedResponse
    {
        for ($hop = 0; ; $hop++) {
            $target = $this->check($url);
            $response = $this->request($url, $target['host'], $target['ip'], $maxBytes, $headers);

            if (! in_array($response->status, self::REDIRECT_STATUSES, true)) {
                return $response;
            }

            $location = $response->header('location');
            if ($location === null) {
                return $response;
            }
            if ($hop >= self::MAX_REDIRECTS) {
                throw UnsafeFetch::tooManyRedirects($url);
            }

            $url = $this->follow($url, $location);
        }
    }

    /**
     * Sends JSON with POST, checked like get(). A redirect is never followed: the body and the
     * headers (which may carry a key) go to the address that was asked for and nowhere else.
     *
     * @param  array<string, string>  $headers  extra request headers
     *
     * @throws UnsafeFetch when the URL is not allowed, the request fails or the answer is too large
     */
    public function postJson(string $url, string $json, array $headers = [], int $maxBytes = self::MAX_BYTES, int $timeout = self::TIMEOUT_SECONDS): FetchedResponse
    {
        $target = $this->check($url);

        return $this->request($url, $target['host'], $target['ip'], $maxBytes, ['Content-Type' => 'application/json', ...$headers], $json, $timeout);
    }

    /**
     * Whether an IP address is on the public internet. IPv4 addresses carried inside IPv6
     * (mapped `::ffff:a.b.c.d`, NAT64 `64:ff9b::/96`, 6to4 `2002::/16`) are judged as IPv4.
     */
    public static function isPublicAddress(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (str_contains($ip, ':')) {
            $binary = inet_pton($ip);
            if ($binary === false || strlen($binary) !== 16) {
                return false;
            }

            $embedded = match (true) {
                str_starts_with($binary, str_repeat("\0", 10)."\xff\xff") => substr($binary, 12, 4),
                str_starts_with($binary, "\x00\x64\xff\x9b".str_repeat("\0", 8)) => substr($binary, 12, 4),
                str_starts_with($binary, "\x20\x02") => substr($binary, 2, 4),
                default => null,
            };

            if ($embedded !== null) {
                $ipv4 = inet_ntop($embedded);

                return $ipv4 !== false && self::isPublicAddress($ipv4);
            }
        }

        // FILTER_FLAG_GLOBAL_RANGE (RFC 6890) leaves multicast in: 224.0.0.0/4 and ff00::/8.
        $binary = (string) inet_pton($ip);
        $multicast = strlen($binary) === 4 ? (ord($binary[0]) & 0xF0) === 0xE0 : ord($binary[0]) === 0xFF;

        return ! $multicast && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    /**
     * @return array{host: string, ip: string}
     *
     * @throws UnsafeFetch
     */
    private function check(string $url): array
    {
        $parts = parse_url($url);

        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            throw UnsafeFetch::notHttps($url);
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw UnsafeFetch::refused($url, 'credentials in the URL');
        }
        if (isset($parts['port']) && $parts['port'] !== 443) {
            throw UnsafeFetch::refused($url, 'only port 443 is allowed');
        }
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url) === 1) {
            throw UnsafeFetch::refused($url, 'control characters, spaces or backslashes');
        }

        $host = strtolower(trim($parts['host'], '[]'));

        // One lookup: the address that is checked is the address curl connects to.
        $ips = $this->resolve($host, $url);
        foreach ($ips as $ip) {
            if (! self::isPublicAddress($ip)) {
                throw UnsafeFetch::privateAddress($url, $ip);
            }
        }

        return ['host' => $host, 'ip' => $ips[0]];
    }

    /**
     * @return non-empty-list<string>
     *
     * @throws UnsafeFetch
     */
    private function resolve(string $host, string $url): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false || ! str_contains($host, '.')) {
            throw UnsafeFetch::refused($url, 'not a public host name');
        }

        // The system resolver (it also reads /etc/hosts) for IPv4, DNS for IPv6.
        $ips = gethostbynamel($host.'.');
        $ips = $ips === false ? [] : $ips;

        $records = @dns_get_record($host.'.', DNS_AAAA);
        foreach ($records === false ? [] : $records as $record) {
            if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        $ips = array_values(array_unique($ips));
        if ($ips === []) {
            throw UnsafeFetch::unresolvable($url);
        }

        return $ips;
    }

    /**
     * @param  array<string, string>  $headers
     *
     * @throws UnsafeFetch
     */
    private function request(string $url, string $host, string $ip, int $maxBytes, #[\SensitiveParameter] array $headers, ?string $post = null, int $timeout = self::TIMEOUT_SECONDS): FetchedResponse
    {
        if (! function_exists('curl_init')) {
            throw UnsafeFetch::failed($url, 'the PHP curl extension is missing');
        }

        $body = '';
        $tooLarge = false;
        /** @var array<string, list<string>> $received */
        $received = [];

        $requestHeaders = ['Accept: */*'];
        foreach ($headers as $name => $value) {
            if (preg_match('/^[A-Za-z0-9-]+$/', $name) === 1 && preg_match('/[\r\n]/', $value) !== 1) {
                $requestHeaders[] = $name.': '.$value;
            }
        }

        $handle = curl_init();
        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_NOPROXY => '*',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'WalnutCMS/'.config('walnut.version', '1'),
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_MAXFILESIZE => $maxBytes,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$received): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $received = [];
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $received[strtolower(trim($name))][] = trim($value);
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, &$tooLarge, $maxBytes): int {
                if (strlen($body) + strlen($chunk) > $maxBytes) {
                    $tooLarge = true;

                    return -1;   // aborts the transfer
                }
                $body .= $chunk;

                return strlen($chunk);
            },
        ]);

        if ($post !== null) {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, $post);
        }

        // Pin the checked address. An IP literal needs no lookup (and a colon-separated IPv6
        // host would not fit the "host:port:address" format).
        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            curl_setopt($handle, CURLOPT_RESOLVE, [$host.':443:'.(str_contains($ip, ':') ? '['.$ip.']' : $ip)]);
        }

        $ok = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $errorNumber = curl_errno($handle);
        $error = curl_error($handle);

        if ($tooLarge || $errorNumber === CURLE_FILESIZE_EXCEEDED) {
            throw UnsafeFetch::tooLarge($url, $maxBytes);
        }
        if ($ok === false || $errorNumber !== 0) {
            throw UnsafeFetch::failed($url, $error !== '' ? $error : 'curl error '.$errorNumber);
        }

        return new FetchedResponse($url, $status, $received, $body);
    }

    /**
     * The absolute URL a `Location` header points to.
     *
     * @throws UnsafeFetch
     */
    private function follow(string $from, string $location): string
    {
        $location = trim($location);

        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location) === 1) {
            return $location;   // absolute; check() refuses anything but https
        }
        if (str_starts_with($location, '//')) {
            return 'https:'.$location;
        }
        if (str_starts_with($location, '/')) {
            $host = (string) parse_url($from, PHP_URL_HOST);

            return 'https://'.$host.$location;
        }

        throw UnsafeFetch::refused($location, 'a relative redirect');
    }
}
