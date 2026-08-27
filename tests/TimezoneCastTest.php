<?php

namespace ImranAli\SmartTimezone\Tests;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use ImranAli\SmartTimezone\Casts\TimezoneDateTime;

class TimezoneCastTest extends TestCase
{
    private TimezoneDateTime $cast;

    protected function setUp(): void
    {
        parent::setUp();

        session(['user_timezone' => 'Asia/Karachi']);

        $this->cast = new TimezoneDateTime;
    }

    private function mockModel(): Model
    {
        return new class extends Model
        {
            protected $guarded = [];
        };
    }

    public function test_get_returns_null_for_null_value(): void
    {
        $result = $this->cast->get($this->mockModel(), 'created_at', null, []);

        $this->assertNull($result);
    }

    public function test_get_converts_utc_to_user_timezone(): void
    {
        $result = $this->cast->get($this->mockModel(), 'created_at', '2026-06-25 10:00:00', []);

        $this->assertInstanceOf(Carbon::class, $result);
        $this->assertEquals('Asia/Karachi', $result->getTimezone()->getName());
        $this->assertEquals('15:00', $result->format('H:i'));
    }

    public function test_get_handles_carbon_instance(): void
    {
        $date = Carbon::parse('2026-06-25 10:00:00', 'UTC');
        $result = $this->cast->get($this->mockModel(), 'created_at', $date, []);

        $this->assertEquals('Asia/Karachi', $result->getTimezone()->getName());
        $this->assertEquals('15:00', $result->format('H:i'));
    }

    public function test_get_handles_timestamp(): void
    {
        $timestamp = Carbon::parse('2026-06-25 10:00:00', 'UTC')->timestamp;
        $result = $this->cast->get($this->mockModel(), 'created_at', $timestamp, []);

        $this->assertInstanceOf(Carbon::class, $result);
    }

    public function test_set_returns_null_for_null_value(): void
    {
        $result = $this->cast->set($this->mockModel(), 'created_at', null, []);

        $this->assertNull($result);
    }

    public function test_set_converts_to_utc_for_storage(): void
    {
        $localDate = Carbon::parse('2026-06-25 15:00:00', 'Asia/Karachi');
        $result = $this->cast->set($this->mockModel(), 'created_at', $localDate, []);

        $this->assertEquals('2026-06-25 10:00:00', $result);
    }

    public function test_set_converts_string_date_to_utc(): void
    {
        $result = $this->cast->set($this->mockModel(), 'created_at', '2026-06-25 15:00:00', []);

        $this->assertNotNull($result);
    }

    public function test_get_uses_default_timezone_when_no_session(): void
    {
        session()->forget('user_timezone');

        $result = $this->cast->get($this->mockModel(), 'created_at', '2026-06-25 10:00:00', []);

        $this->assertEquals('UTC', $result->getTimezone()->getName());
    }
}
