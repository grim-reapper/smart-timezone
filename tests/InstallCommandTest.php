<?php

namespace ImranAli\SmartTimezone\Tests;

class InstallCommandTest extends TestCase
{
    public function test_install_command_publishes_config(): void
    {
        $configPath = config_path('smart-timezone.php');

        @unlink($configPath);

        $this->artisan('smart-timezone:install', ['--no-interaction' => true])
            ->assertSuccessful();

        $this->assertFileExists($configPath);

        @unlink($configPath);
    }
}
