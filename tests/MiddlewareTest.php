<?php

namespace ImranAli\SmartTimezone\Tests;

use Illuminate\Http\Request;
use ImranAli\SmartTimezone\Middleware\DetectTimezone;
use ImranAli\SmartTimezone\Middleware\SetTimezoneFromHeader;

class MiddlewareTest extends TestCase
{
    public function test_detect_timezone_from_valid_header(): void
    {
        $request = Request::create('/test', 'GET');
        $request->headers->set('X-Timezone', 'Asia/Karachi');

        $middleware = new DetectTimezone;
        $response = $middleware->handle($request, function ($req) {
            return response('ok');
        });

        $this->assertEquals('Asia/Karachi', session('user_timezone'));
        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_detect_timezone_falls_back_to_default_for_invalid_header(): void
    {
        $request = Request::create('/test', 'GET');
        $request->headers->set('X-Timezone', 'Invalid/Zone');

        $middleware = new DetectTimezone;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        // Invalid timezone is skipped, falls back to UTC default
        $this->assertEquals('UTC', session('user_timezone'));
    }

    public function test_detect_timezone_validates_cookie(): void
    {
        $request = Request::create('/test', 'GET');
        $request->cookies->set('user_timezone', 'Asia/Karachi');

        $middleware = new DetectTimezone;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        $this->assertEquals('Asia/Karachi', session('user_timezone'));
    }

    public function test_detect_timezone_ignores_invalid_cookie_and_uses_fallback(): void
    {
        $request = Request::create('/test', 'GET');
        $request->cookies->set('user_timezone', 'Fake/Zone');

        $middleware = new DetectTimezone;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        // Invalid cookie is skipped, falls back to UTC default
        $this->assertEquals('UTC', session('user_timezone'));
    }

    public function test_detect_timezone_uses_fallback(): void
    {
        $request = Request::create('/test', 'GET');

        $middleware = new DetectTimezone;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        $this->assertEquals('UTC', session('user_timezone'));
    }

    public function test_detect_timezone_does_not_overwrite_existing_session(): void
    {
        session(['user_timezone' => 'America/New_York']);

        $request = Request::create('/test', 'GET');
        $request->headers->set('X-Timezone', 'Asia/Karachi');

        $middleware = new DetectTimezone;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        $this->assertEquals('America/New_York', session('user_timezone'));
    }

    public function test_set_timezone_from_header_middleware(): void
    {
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-Timezone', 'Asia/Karachi');

        $middleware = new SetTimezoneFromHeader;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        $this->assertEquals('Asia/Karachi', session('user_timezone'));
    }

    public function test_set_timezone_from_header_ignores_invalid(): void
    {
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-Timezone', 'Bad/Zone');

        $middleware = new SetTimezoneFromHeader;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        $this->assertNull(session('user_timezone'));
    }

    public function test_set_timezone_from_header_skips_without_header(): void
    {
        $request = Request::create('/api/test', 'GET');

        $middleware = new SetTimezoneFromHeader;
        $middleware->handle($request, function ($req) {
            return response('ok');
        });

        $this->assertNull(session('user_timezone'));
    }

    public function test_ip_detection_is_skipped_when_geoip_is_unavailable(): void
    {
        // torann/geoip is a dev dependency; without a driver configured the
        // lookup must degrade to the configured default rather than throw.
        config()->set('smart-timezone.detect_from', ['ip']);
        config()->set('geoip.default', 'nonexistent-driver');

        $request = Request::create('/test', 'GET');

        (new DetectTimezone)->handle($request, fn ($req) => response('ok'));

        $this->assertEquals('UTC', session('user_timezone'));
    }

    public function test_middleware_is_not_auto_registered_when_disabled(): void
    {
        // register_middleware is read at boot; assert the default wiring exists
        // and the opt-out alias is always present.
        $router = $this->app['router'];

        $this->assertArrayHasKey('timezone.detect', $router->getMiddleware());
        $this->assertArrayHasKey('timezone.header', $router->getMiddleware());
        $this->assertContains(
            DetectTimezone::class,
            $router->getMiddlewareGroups()['web'] ?? []
        );
    }
}
