<?php

namespace ImranAli\SmartTimezone\Tests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use ImranAli\SmartTimezone\Events\TimezoneDetected;
use ImranAli\SmartTimezone\Middleware\DetectTimezone;
use ImranAli\SmartTimezone\Middleware\SetTimezoneFromHeader;

class TimezoneDetectedEventTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([TimezoneDetected::class]);
    }

    public function test_detect_middleware_dispatches_with_matched_source(): void
    {
        $request = Request::create('/', 'GET');
        $request->headers->set('X-Timezone', 'Asia/Karachi');

        (new DetectTimezone)->handle($request, fn ($r) => response('ok'));

        Event::assertDispatched(TimezoneDetected::class, function (TimezoneDetected $e) {
            return $e->timezone === 'Asia/Karachi' && $e->source === 'header';
        });
    }

    public function test_detect_middleware_dispatches_default_source_when_nothing_matches(): void
    {
        (new DetectTimezone)->handle(Request::create('/', 'GET'), fn ($r) => response('ok'));

        Event::assertDispatched(TimezoneDetected::class, function (TimezoneDetected $e) {
            return $e->timezone === 'UTC' && $e->source === 'default';
        });
    }

    public function test_detect_middleware_does_not_dispatch_when_session_already_set(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        (new DetectTimezone)->handle(Request::create('/', 'GET'), fn ($r) => response('ok'));

        Event::assertNotDispatched(TimezoneDetected::class);
    }

    public function test_header_middleware_dispatches_route_source(): void
    {
        $request = Request::create('/api/x', 'GET');
        $request->headers->set('X-Timezone', 'Europe/London');

        (new SetTimezoneFromHeader)->handle($request, fn ($r) => response('ok'));

        Event::assertDispatched(TimezoneDetected::class, function (TimezoneDetected $e) {
            return $e->timezone === 'Europe/London' && $e->source === 'header';
        });
    }

    public function test_route_dispatches_route_source(): void
    {
        $this->postJson('/_smart-timezone/set', ['timezone' => 'America/New_York'])->assertOk();

        Event::assertDispatched(TimezoneDetected::class, function (TimezoneDetected $e) {
            return $e->timezone === 'America/New_York' && $e->source === 'route';
        });
    }
}
