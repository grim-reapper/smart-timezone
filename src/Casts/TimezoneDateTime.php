<?php

namespace ImranAli\SmartTimezone\Casts;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use ImranAli\SmartTimezone\Support\Timezones;

/**
 * Casts a stored UTC datetime to the resolved user timezone on read, and
 * back to UTC on write.
 *
 * @implements CastsAttributes<Carbon|null, mixed>
 */
class TimezoneDateTime implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->parseAsUtc($value)->setTimezone($this->resolveTimezone($model, $attributes));
    }

    /**
     * Prepare the value for storage. Naive values are interpreted in the
     * resolved user timezone; values carrying an explicit offset/zone keep it.
     * Everything is stored as UTC.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $tz = $this->resolveTimezone($model, $attributes);

        if ($value instanceof CarbonInterface || $value instanceof \DateTimeInterface) {
            $date = Carbon::instance(Carbon::parse($value));
        } elseif (is_int($value) || (is_string($value) && ctype_digit($value))) {
            $date = Carbon::createFromTimestamp((int) $value, 'UTC');
        } elseif ($this->isNaiveDateString((string) $value)) {
            // A bare "Y-m-d H:i:s" is the user's wall-clock time.
            $date = Carbon::parse((string) $value, $tz);
        } else {
            $date = Carbon::parse((string) $value);
        }

        return $date->clone()->setTimezone('UTC')->toDateTimeString();
    }

    /**
     * Resolve the timezone to render this attribute in.
     *
     * Priority:
     * 1. Valid API header on the current request (mobile / SPA override)
     * 2. Authenticated user's DB column (source of truth once logged in)
     * 3. Session value (cookie / IP detection via middleware)
     * 4. The model's own timezone column (for user-owned rows)
     * 5. Config default
     */
    protected function resolveTimezone(Model $model, array $attributes): string
    {
        if ($tz = $this->fromHeader()) {
            return $tz;
        }

        $userColumn = config('smart-timezone.user_column');

        if ($userColumn && auth()->check()) {
            $user = auth()->user();
            $tz = $user->getRawOriginal($userColumn) ?? $user->getAttribute($userColumn);
            if (Timezones::isValid($tz)) {
                return $tz;
            }
        }

        if (app()->bound('session')) {
            $tz = session(config('smart-timezone.session_key', 'user_timezone'));
            if (Timezones::isValid($tz)) {
                return $tz;
            }
        }

        if ($userColumn) {
            $tz = $model->getRawOriginal($userColumn) ?? ($attributes[$userColumn] ?? null);
            if (Timezones::isValid($tz)) {
                return $tz;
            }
        }

        return Timezones::fallback(config('smart-timezone.default'));
    }

    protected function parseAsUtc(mixed $value): Carbon
    {
        if ($value instanceof CarbonInterface) {
            return Carbon::instance($value)->clone();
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
        if (! app()->bound('request')) {
            return null;
        }

        $tz = request()->header(config('smart-timezone.api_header', 'X-Timezone'));

        return Timezones::isValid($tz) ? $tz : null;
    }

    protected function isNaiveDateString(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', trim($value));
    }
}
