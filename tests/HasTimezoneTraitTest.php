<?php

namespace ImranAli\SmartTimezone\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;
use ImranAli\SmartTimezone\Traits\HasTimezone;

class HasTimezoneTraitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Create a testable users table
        Schema::create('test_users', function (Blueprint $table) {
            $table->id();
            $table->string('timezone')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_users');
        parent::tearDown();
    }

    public function test_get_timezone_returns_session_fallback(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        $user = new TestUser;
        $user->timezone = null;

        $this->assertEquals('Asia/Karachi', $user->getTimezone());
    }

    public function test_get_timezone_returns_db_value(): void
    {
        session(['user_timezone' => 'America/New_York']);

        $user = new TestUser;
        $user->timezone = 'Asia/Karachi';

        $this->assertEquals('Asia/Karachi', $user->getTimezone());
    }

    public function test_get_timezone_returns_default_when_no_session_or_db(): void
    {
        session()->forget('user_timezone');

        $user = new TestUser;
        $user->timezone = null;

        $this->assertEquals('UTC', $user->getTimezone());
    }

    public function test_boot_saving_sets_timezone_from_session(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        $user = new TestUser;
        $user->save();

        $user->refresh();

        $this->assertEquals('Asia/Karachi', $user->getAttribute('timezone'));
    }

    public function test_boot_saving_does_not_override_existing_timezone(): void
    {
        session(['user_timezone' => 'America/New_York']);

        $user = new TestUser;
        $user->timezone = 'Asia/Karachi';
        $user->save();

        $user->refresh();

        $this->assertEquals('Asia/Karachi', $user->getAttribute('timezone'));
    }

    public function test_get_date_in_timezone_converts_from_utc(): void
    {
        session(['user_timezone' => 'Asia/Karachi']);

        $user = new TestUser;
        $user->save();
        $user->forceFill(['created_at' => '2026-06-25 10:00:00'])->save();

        $local = $user->getDateInTimezone('created_at');

        $this->assertEquals('Asia/Karachi', $local->getTimezone()->getName());
        $this->assertEquals('15:00', $local->format('H:i'));
    }

    public function test_get_date_in_timezone_returns_null_for_empty(): void
    {
        $this->assertNull((new TestUser)->getDateInTimezone('created_at'));
    }

    public function test_auto_save_can_be_disabled(): void
    {
        config()->set('smart-timezone.auto_save_timezone', false);
        session(['user_timezone' => 'Asia/Karachi']);

        $user = new TestUser;
        $user->save();

        $this->assertNull($user->fresh()->getAttribute('timezone'));
    }

    public function test_scope_in_timezone_filters_users(): void
    {
        $user1 = new TestUser;
        $user1->timezone = 'Asia/Karachi';
        $user1->save();

        $user2 = new TestUser;
        $user2->timezone = 'America/New_York';
        $user2->save();

        $results = TestUser::inTimezone('Asia/Karachi')->get();

        $this->assertCount(1, $results);
        $this->assertEquals('Asia/Karachi', $results->first()->getAttribute('timezone'));
    }
}

class TestUser extends Authenticatable
{
    use HasTimezone;

    protected $table = 'test_users';

    protected $guarded = [];

    public $timestamps = true;
}
