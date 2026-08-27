<?php

namespace ImranAli\SmartTimezone\Tests;

use Carbon\Carbon;
use ImranAli\SmartTimezone\Helpers\TimezoneHelper;

class TimezoneHelperTest extends TestCase
{
    private TimezoneHelper $helper;

    protected function setUp(): void
    {
        parent::setUp();

        session(['user_timezone' => 'Asia/Karachi']);

        $this->helper = new TimezoneHelper;
    }

    public function test_returns_current_timezone_from_session(): void
    {
        $this->assertEquals('Asia/Karachi', $this->helper->current());
    }

    public function test_converts_utc_date_to_user_timezone(): void
    {
        $utc = Carbon::parse('2026-06-25 10:00:00', 'UTC');
        $local = $this->helper->toUserTimezone($utc);

        $this->assertEquals('Asia/Karachi', $local->getTimezone()->getName());
        $this->assertEquals('15:00', $local->format('H:i'));
    }

    public function test_converts_string_date_to_user_timezone(): void
    {
        $local = $this->helper->toUserTimezone('2026-06-25 10:00:00');

        $this->assertEquals('Asia/Karachi', $local->getTimezone()->getName());
    }

    public function test_naive_string_is_treated_as_utc_even_when_app_timezone_differs(): void
    {
        config()->set('app.timezone', 'America/New_York');
        date_default_timezone_set('America/New_York');

        // Stored value is UTC 10:00 -> 15:00 in Karachi, regardless of app.timezone.
        $local = $this->helper->toUserTimezone('2026-06-25 10:00:00');

        $this->assertEquals('15:00', $local->format('H:i'));

        date_default_timezone_set('UTC');
    }

    public function test_format_returns_empty_string_for_null(): void
    {
        $this->assertSame('', $this->helper->format(null, 'H:i'));
    }

    public function test_to_user_timezone_returns_null_for_null(): void
    {
        $this->assertNull($this->helper->toUserTimezone(null));
    }

    public function test_returns_default_timezone_when_no_session(): void
    {
        session()->forget('user_timezone');

        $this->assertEquals('UTC', $this->helper->current());
    }
}
