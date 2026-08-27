<?php

namespace ImranAli\SmartTimezone\Middleware;

use Closure;
use Illuminate\Http\Request;
use ImranAli\SmartTimezone\Events\TimezoneDetected;
use ImranAli\SmartTimezone\Support\Timezones;
use Symfony\Component\HttpFoundation\Response;

class SetTimezoneFromHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $timezone = $request->header(config('smart-timezone.api_header', 'X-Timezone'));

        if (Timezones::isValid($timezone)) {
            if (app()->bound('session')) {
                session()->put(config('smart-timezone.session_key', 'user_timezone'), $timezone);
            }

            $this->maybePersist($request, $timezone);

            event(new TimezoneDetected($timezone, 'header', $request));
        }

        return $next($request);
    }

    protected function maybePersist(Request $request, string $timezone): void
    {
        if (! config('smart-timezone.auto_save_timezone', true)) {
            return;
        }

        if (! ($column = config('smart-timezone.user_column')) || ! ($user = $request->user())) {
            return;
        }

        $current = $user->getRawOriginal($column) ?? $user->getAttribute($column);

        if (blank($current)) {
            $user->forceFill([$column => $timezone])->saveQuietly();
        }
    }
}
