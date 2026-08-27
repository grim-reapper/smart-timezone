<?php

namespace ImranAli\SmartTimezone\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;
use ImranAli\SmartTimezone\Casts\TimezoneDateTime;

class TimezoneResolutionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function ($table) {
            $table->id();
            $table->string('timezone')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('users');
        parent::tearDown();
    }

    private function model(): Model
    {
        return new class extends Model
        {
            protected $guarded = [];
        };
    }

    public function test_authenticated_user_db_column_beats_stale_session(): void
    {
        session(['user_timezone' => 'America/New_York']); // e.g. guess from IP before login

        $user = new ResolutionUser(['timezone' => 'Asia/Karachi']);
        $this->actingAs($user);

        $cast = new TimezoneDateTime;
        $result = $cast->get($this->model(), 'created_at', '2026-06-25 10:00:00', []);

        $this->assertSame('Asia/Karachi', $result->getTimezone()->getName());
    }

    public function test_request_header_beats_authenticated_user_db_column(): void
    {
        $user = new ResolutionUser(['timezone' => 'Asia/Karachi']);
        $this->actingAs($user);

        request()->headers->set('X-Timezone', 'Europe/Paris');

        $cast = new TimezoneDateTime;
        $result = $cast->get($this->model(), 'created_at', '2026-06-25 10:00:00', []);

        $this->assertSame('Europe/Paris', $result->getTimezone()->getName());
    }
}

class ResolutionUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}
