<?php

use Illuminate\Support\Facades\Route;
use ImranAli\SmartTimezone\Http\SetTimezoneController;

$prefix = trim((string) config('smart-timezone.route_prefix', '_smart-timezone'), '/');
$middleware = (array) config('smart-timezone.route_middleware', ['web']);

if ($throttle = config('smart-timezone.route_throttle')) {
    $middleware[] = 'throttle:'.$throttle;
}

Route::middleware($middleware)
    ->prefix($prefix)
    ->group(function () {
        Route::post('set', SetTimezoneController::class)->name('smart-timezone.set');
    });
