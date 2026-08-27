<?php

namespace ImranAli\SmartTimezone\Tests;

use ImranAli\SmartTimezone\SmartTimezoneServiceProvider;
use ImranAli\SmartTimezone\Support\Timezones;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Timezones::flush();
    }

    protected function getPackageProviders($app)
    {
        return [
            SmartTimezoneServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('app.timezone', 'UTC');
        $app['config']->set('smart-timezone.default', 'UTC');
        $app['config']->set('smart-timezone.detect_from', ['header', 'cookie', 'user', 'ip']);
        $app['config']->set('smart-timezone.session_key', 'user_timezone');
        $app['config']->set('smart-timezone.cookie_name', 'user_timezone');
        $app['config']->set('smart-timezone.user_column', 'timezone');
        $app['config']->set('smart-timezone.auto_save_timezone', true);
        $app['config']->set('smart-timezone.register_middleware', true);
    }
}
