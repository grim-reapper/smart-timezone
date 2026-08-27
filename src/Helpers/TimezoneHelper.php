<?php

namespace ImranAli\SmartTimezone\Helpers;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use ImranAli\SmartTimezone\Support\Timezones;

class TimezoneHelper
{
    /**
     * Resolve the timezone for the current request/user.
     *
     * Priority:
     * 1. Valid API header on the current request (mobile / SPA override)
     * 2. Authenticated user's DB column (source of truth once logged in)
     * 3. Session value (set by DetectTimezone from cookie / IP detection)
     * 4. Config default
     */
    public function current(): string
    {
        if ($tz = $this->fromHeader()) {
            return $tz;
        }

        if ($tz = $this->fromUser()) {
            return $tz;
        }

        if ($tz = $this->fromSession()) {
            return $tz;
        }

        return Timezones::fallback(config('smart-timezone.default'));
    }

    /**
     * Convert a datetime (assumed UTC when naive) into the current timezone.
     */
    public function toUserTimezone(mixed $date): ?Carbon
    {
        if ($date === null || $date === '') {
            return null;
        }

        return $this->parseFromStorage($date)->setTimezone($this->current());
    }

    /**
     * Convert and format a datetime in the current timezone.
     */
    public function format(mixed $date, string $format): string
    {
        return optional($this->toUserTimezone($date))->format($format) ?? '';
    }

    /**
     * Parse a value coming from storage. Naive strings are treated as UTC;
     * values carrying an explicit offset/zone keep it.
     */
    public function parseFromStorage(mixed $value): Carbon
    {
        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value);
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance(Carbon::parse($value));
        }

        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return Carbon::createFromTimestamp((int) $value, 'UTC');
        }

        return Carbon::parse((string) $value, 'UTC');
    }

    protected function fromHeader(): ?string
    {
        if (! $this->hasRequest()) {
            return null;
        }

        $header = config('smart-timezone.api_header', 'X-Timezone');
        $tz = request()->header($header);

        return Timezones::isValid($tz) ? $tz : null;
    }

    protected function fromUser(): ?string
    {
        if (! ($column = config('smart-timezone.user_column'))) {
            return null;
        }

        if (! auth()->check()) {
            return null;
        }

        $tz = auth()->user()->getRawOriginal($column) ?? auth()->user()->getAttribute($column);

        return Timezones::isValid($tz) ? $tz : null;
    }

    protected function fromSession(): ?string
    {
        if (! app()->bound('session')) {
            return null;
        }

        $tz = session(config('smart-timezone.session_key', 'user_timezone'));

        return Timezones::isValid($tz) ? $tz : null;
    }

    protected function hasRequest(): bool
    {
        return app()->bound('request');
    }
}
