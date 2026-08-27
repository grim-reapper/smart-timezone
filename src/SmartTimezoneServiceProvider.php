<?php

namespace ImranAli\SmartTimezone;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use ImranAli\SmartTimezone\Console\InstallCommand;
use ImranAli\SmartTimezone\Helpers\TimezoneHelper;
use ImranAli\SmartTimezone\Middleware\DetectTimezone;
use ImranAli\SmartTimezone\Middleware\SetTimezoneFromHeader;
use ImranAli\SmartTimezone\Support\BladeExpression;

class SmartTimezoneServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/smart-timezone.php', 'smart-timezone');

        $this->app->singleton('smart-timezone', fn () => new TimezoneHelper);
        $this->app->alias('smart-timezone', TimezoneHelper::class);
    }

    public function boot(): void
    {
        $this->registerPublishing();
        $this->registerMiddleware();
        $this->registerBladeDirective();
        $this->registerCarbonMacro();

        if (config('smart-timezone.enable_js_route')) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }
    }

    protected function registerPublishing(): void
    {
        $this->publishes([
            __DIR__.'/../config/smart-timezone.php' => config_path('smart-timezone.php'),
        ], ['config', 'smart-timezone-config']);

        $this->publishes([
            __DIR__.'/../resources/js/timezone-detect.js' => public_path('vendor/smart-timezone/timezone-detect.js'),
        ], ['assets', 'smart-timezone-assets']);

        $this->publishes([
            __DIR__.'/database/migrations/add_timezone_to_users_table.php' => database_path('migrations/'.date('Y_m_d_His').'_add_timezone_to_users_table.php'),
        ], ['migrations', 'smart-timezone-migrations']);
    }

    protected function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app['router'];

        $router->aliasMiddleware('timezone.detect', DetectTimezone::class);
        $router->aliasMiddleware('timezone.header', SetTimezoneFromHeader::class);

        if (! config('smart-timezone.register_middleware', true)) {
            return;
        }

        $router->pushMiddlewareToGroup('web', DetectTimezone::class);
        $router->pushMiddlewareToGroup('api', SetTimezoneFromHeader::class);
    }

    protected function registerBladeDirective(): void
    {
        // @usertime($date) or @usertime($date, 'Y-m-d H:i')
        Blade::directive('usertime', function ($expression) {
            [$date, $format] = BladeExpression::splitFirstArgument($expression);

            if ($format !== null) {
                return "<?php echo app('smart-timezone')->format({$date}, {$format}); ?>";
            }

            return "<?php echo app('smart-timezone')->toUserTimezone({$date}); ?>";
        });
    }

    protected function registerCarbonMacro(): void
    {
        $macro = function () {
            /** @var CarbonInterface $this */
            return app('smart-timezone')->toUserTimezone($this);
        };

        if (! Carbon::hasMacro('inUserTimezone')) {
            Carbon::macro('inUserTimezone', $macro);
        }

        if (! CarbonImmutable::hasMacro('inUserTimezone')) {
            CarbonImmutable::macro('inUserTimezone', $macro);
        }
    }
}
