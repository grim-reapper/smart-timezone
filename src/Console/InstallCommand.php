<?php

namespace ImranAli\SmartTimezone\Console;

use Illuminate\Console\Command;

class InstallCommand extends Command
{
    protected $signature = 'smart-timezone:install {--force : Overwrite any existing published files}';

    protected $description = 'Publish SmartTimezone config, assets and migration';

    public function handle(): int
    {
        $provider = 'ImranAli\SmartTimezone\SmartTimezoneServiceProvider';
        $force = (bool) $this->option('force');

        $this->components->info('Publishing SmartTimezone files...');

        $this->call('vendor:publish', array_filter([
            '--provider' => $provider,
            '--tag' => 'smart-timezone-config',
            '--force' => $force,
        ]));

        $this->call('vendor:publish', array_filter([
            '--provider' => $provider,
            '--tag' => 'smart-timezone-assets',
            '--force' => $force,
        ]));

        if ($this->option('no-interaction') || $this->confirm('Publish the users.timezone migration?', true)) {
            $this->call('vendor:publish', array_filter([
                '--provider' => $provider,
                '--tag' => 'smart-timezone-migrations',
                '--force' => $force,
            ]));
        }

        $this->newLine();
        $this->components->info('SmartTimezone installed.');
        $this->components->bulletList([
            'Run: php artisan migrate',
            'Add before </body> in your layout:',
            '<script src="{{ asset(\'vendor/smart-timezone/timezone-detect.js\') }}"></script>',
            'Ensure <meta name="csrf-token" content="{{ csrf_token() }}"> is in your <head>',
        ]);

        return self::SUCCESS;
    }
}
