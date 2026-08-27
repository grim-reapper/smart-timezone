<?php

namespace ImranAli\SmartTimezone\Tests;

use ImranAli\SmartTimezone\Support\Timezones;
use PHPUnit\Framework\TestCase as BaseTestCase;

class TimezonesSupportTest extends BaseTestCase
{
    public function test_is_valid(): void
    {
        $this->assertTrue(Timezones::isValid('Asia/Karachi'));
        $this->assertFalse(Timezones::isValid('Not/Real'));
        $this->assertFalse(Timezones::isValid('+05:00'));
        $this->assertFalse(Timezones::isValid(null));
        $this->assertFalse(Timezones::isValid(''));
        $this->assertFalse(Timezones::isValid(123));
    }

    public function test_fallback(): void
    {
        $this->assertSame('Asia/Karachi', Timezones::fallback('Asia/Karachi'));
        $this->assertSame('UTC', Timezones::fallback('garbage'));
        $this->assertSame('Europe/London', Timezones::fallback(null, 'Europe/London'));
        $this->assertSame('UTC', Timezones::fallback('garbage', 'also-garbage'));
    }
}
