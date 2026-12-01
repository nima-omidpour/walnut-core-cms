<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Testing\TestResponse;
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
        app('auth')->forgetGuards();

        /** @var TestCase $test */
        $test = $this->test;

        $cookie = (string) config('session.cookie');
        if ($this->sessionId !== null) {
            $test->withCookie($cookie, $this->sessionId);
        }

        // Sanctum treats requests from the site's own host as stateful (session) requests.
        $response = $test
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
