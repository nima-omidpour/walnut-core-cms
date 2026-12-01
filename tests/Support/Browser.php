<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
use Pest\Support\HigherOrderTapProxy;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * A test client that behaves like the admin SPA in a browser: it sends the session cookie back
 * on every request and forgets the in-memory auth state in between, so tests exercise real
 * session behaviour (regeneration, timeouts, logout) instead of the test client's shortcuts.
 */
final class Browser
{
    private ?string $sessionId = null;

    /**
     * @param  object  $test  the running test; Pest passes a proxy that forwards every call to it
     */
    public function __construct(private readonly object $test) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    public function json(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        // Every request in real life starts a fresh process. Here the application is shared, so
        // forget the guards and restore the default guard that `auth:sanctum` switched (it also
        // overwrites config('auth.defaults.guard'), so the name cannot be read back from there).
        app('auth')->forgetGuards();
        app('auth')->shouldUse('web');

        // The session store is a shared object too: its in-memory attributes would leak from one
        // request (and one simulated browser) into the next. Clear them; the saved sessions stay
        // in the handler and are loaded again by session ID.
        app('session.store')->flush();

        // Pest hands over a proxy; talk to the real test case so cookies and headers are set on it.
        /** @var TestCase $test */
        $test = $this->test instanceof HigherOrderTapProxy ? $this->test->target : $this->test;

        // Always set the cookie, even to nothing: the test case remembers cookies between requests,
        // and a second browser must not inherit the first browser's session.
        $cookie = (string) config('session.cookie');
        $test->withCookie($cookie, $this->sessionId ?? '');

        // A browser sends GET parameters in the URL, not as a JSON body.
        if (strtoupper($method) === 'GET' && $data !== []) {
            $uri .= (str_contains($uri, '?') ? '&' : '?').http_build_query($data);
            $data = [];
        }

        // JSON requests only carry cookies after withCredentials(), as a browser's fetch() with
        // credentials does. Sanctum treats requests from the site's own host as stateful.
        $response = $test
            ->withCredentials()
            ->withHeaders(['Referer' => (string) config('app.url'), ...$headers])
            ->json($method, $uri, $data);

        $sent = $response->getCookie($cookie);
        if ($sent !== null && $sent->getValue() !== null) {
            $this->sessionId = $sent->getValue();
        }

        return $response;
    }

    public function sessionId(): ?string
    {
        return $this->sessionId;
    }

    /**
     * @return TestResponse<Response>
     */
    public function login(string $login, string $password): TestResponse
    {
        return $this->json('POST', '/admin/login', ['login' => $login, 'password' => $password]);
    }
}
