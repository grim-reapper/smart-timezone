<?php

namespace ImranAli\SmartTimezone\Tests;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;
use ImranAli\SmartTimezone\Traits\HasTimezone;

class SetTimezoneRouteTest extends TestCase
{
    public function test_it_stores_a_valid_timezone_in_the_session(): void
    {
        $response = $this->postJson('/_smart-timezone/set', ['timezone' => 'Asia/Karachi']);

        $response->assertOk()->assertJson(['status' => 'ok', 'timezone' => 'Asia/Karachi']);
        $this->assertSame('Asia/Karachi', session('user_timezone'));
    }

    public function test_it_rejects_an_invalid_timezone(): void
    {
        $this->postJson('/_smart-timezone/set', ['timezone' => 'Not/Real'])
            ->assertStatus(422);
    }

    public function test_it_is_rate_limited(): void
    {
        // Default limiter is "10,1".
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/_smart-timezone/set', ['timezone' => 'UTC'])->assertOk();
        }

        $this->postJson('/_smart-timezone/set', ['timezone' => 'UTC'])->assertStatus(429);
    }

    public function test_it_persists_to_an_authenticated_user_when_column_is_empty(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('timezone')->nullable();
            $table->timestamps();
        });

        $user = RouteUser::create(['timezone' => null]);

        $this->actingAs($user)
            ->postJson('/_smart-timezone/set', ['timezone' => 'Europe/London'])
            ->assertOk();

        $this->assertSame('Europe/London', $user->fresh()->timezone);

        Schema::dropIfExists('users');
    }
}

class RouteUser extends Authenticatable
{
    use HasTimezone;

    protected $table = 'users';

    protected $guarded = [];
}
