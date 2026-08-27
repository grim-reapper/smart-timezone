<?php

namespace ImranAli\SmartTimezone\Middleware;

use Closure;
use Illuminate\Http\Request;
use ImranAli\SmartTimezone\Events\TimezoneDetected;
use ImranAli\SmartTimezone\Support\Timezones;
use Symfony\Component\HttpFoundation\Response;
use Torann\GeoIP\Facades\GeoIP;

class DetectTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = config('smart-timezone.session_key', 'user_timezone');

        if (app()->bound('session') && ! session()->has($key)) {
            [$timezone, $source] = $this->detectTimezone($request);

            session()->put($key, $timezone);

            event(new TimezoneDetected($timezone, $source, $request));
        }

        return $next($request);
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function detectTimezone(Request $request): array
    {
        foreach ((array) config('smart-timezone.detect_from', []) as $method) {
            $tz = match ($method) {
                'header' => $this->fromHeader($request),
                'cookie' => $this->fromCookie($request),
                'user' => $this->fromUser(),
                'ip' => $this->fromIp($request),
                default => null,
            };

            if (Timezones::isValid($tz)) {
                return [$tz, $method];
            }
        }

        return [Timezones::fallback(config('smart-timezone.default')), 'default'];
    }

    protected function fromHeader(Request $request): ?string
    {
        return $request->header(config('smart-timezone.api_header', 'X-Timezone'));
    }

    protected function fromCookie(Request $request): ?string
    {
        return $request->cookie(config('smart-timezone.cookie_name', 'user_timezone'));
    }

    protected function fromUser(): ?string
    {
        if (! ($column = config('smart-timezone.user_column')) || ! auth()->check()) {
            return null;
        }

        $user = auth()->user();

        return $user->getRawOriginal($column) ?? $user->getAttribute($column);
    }

    protected function fromIp(Request $request): ?string
    {
        if (! function_exists('geoip') && ! class_exists(GeoIP::class)) {
            return null;
        }

        try {
            $location = function_exists('geoip')
                ? geoip($request->ip())
                : GeoIP::getLocation($request->ip());

            return $location->timezone ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
