<?php

namespace ImranAli\SmartTimezone\Tests;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use ImranAli\SmartTimezone\Casts\TimezoneDateTime;

class TimezoneCastSetTest extends TestCase
{
    private TimezoneDateTime $cast;

    protected function setUp(): void
    {
        parent::setUp();
        session(['user_timezone' => 'Asia/Karachi']);
        $this->cast = new TimezoneDateTime;
    }

    private function model(): Model
    {
        return new class extends Model
        {
            protected $guarded = [];
        };
    }

    public function test_naive_string_is_interpreted_in_the_user_timezone(): void
    {
        // 15:00 in Karachi == 10:00 UTC
        $result = $this->cast->set($this->model(), 'published_at', '2026-06-25 15:00:00', []);

        $this->assertSame('2026-06-25 10:00:00', $result);
    }

    public function test_carbon_instance_keeps_its_own_timezone(): void
    {
        $result = $this->cast->set(
            $this->model(),
            'published_at',
            Carbon::parse('2026-06-25 15:00:00', 'Asia/Karachi'),
            []
        );

        $this->assertSame('2026-06-25 10:00:00', $result);
    }

    public function test_string_with_explicit_offset_is_respected(): void
    {
        $result = $this->cast->set($this->model(), 'published_at', '2026-06-25T15:00:00+05:00', []);

        $this->assertSame('2026-06-25 10:00:00', $result);
    }

    public function test_empty_string_is_stored_as_null(): void
    {
        $this->assertNull($this->cast->set($this->model(), 'published_at', '', []));
    }
}
