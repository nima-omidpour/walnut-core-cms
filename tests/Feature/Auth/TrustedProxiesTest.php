<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('web')->get('/test-client-ip', fn (Request $request) => $request->ip());
});

it('ignores X-Forwarded-For when no proxy is trusted', function () {
    config(['walnut.trusted_proxies' => []]);

    $this->get('/test-client-ip', ['X-Forwarded-For' => '203.0.113.7'])->assertSeeText('127.0.0.1');
});

it('uses X-Forwarded-For only from a configured proxy', function () {
    config(['walnut.trusted_proxies' => ['127.0.0.1']]);

    $this->get('/test-client-ip', ['X-Forwarded-For' => '203.0.113.7'])->assertSeeText('203.0.113.7');
});

it('ignores X-Forwarded-For from a proxy that is not listed', function () {
    config(['walnut.trusted_proxies' => ['10.0.0.1']]);

    $this->get('/test-client-ip', ['X-Forwarded-For' => '203.0.113.7'])->assertSeeText('127.0.0.1');
});
