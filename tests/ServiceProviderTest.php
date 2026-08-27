<?php

namespace ImranAli\SmartTimezone\Tests;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use ImranAli\SmartTimezone\Facades\SmartTimezone;
use ImranAli\SmartTimezone\Helpers\TimezoneHelper;

class ServiceProviderTest extends TestCase
{
    public function test_facade_returns_current_timezone(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        $this->assertEquals('Asia/Karachi', SmartTimezone::current());
    }

    public function test_facade_converts_timezone(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        $result = SmartTimezone::toUserTimezone('2026-06-25 10:00:00');

        $this->assertEquals('Asia/Karachi', $result->getTimezone()->getName());
        $this->assertEquals('15:00', $result->format('H:i'));
    }

    public function test_carbon_macro_in_user_timezone(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        $date = Carbon::parse('2026-06-25 10:00:00', 'UTC');
        $local = $date->inUserTimezone();

        $this->assertEquals('Asia/Karachi', $local->getTimezone()->getName());
        $this->assertEquals('15:00', $local->format('H:i'));
    }

    public function test_carbon_immutable_macro_in_user_timezone(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        $local = CarbonImmutable::parse('2026-06-25 10:00:00', 'UTC')->inUserTimezone();

        $this->assertEquals('15:00', $local->format('H:i'));
    }

    public function test_blade_directive_compiles(): void
    {
        $compiled = Blade::compileString('@usertime($date)');

        $this->assertStringContainsString('echo app', $compiled);
        $this->assertStringContainsString('toUserTimezone', $compiled);
    }

    public function test_helper_is_bound_in_container(): void
    {
        $helper = app('smart-timezone');

        $this->assertNotNull($helper);
        $this->assertInstanceOf(TimezoneHelper::class, $helper);
    }
}
