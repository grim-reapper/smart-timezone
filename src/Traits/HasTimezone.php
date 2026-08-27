<?php

namespace ImranAli\SmartTimezone\Traits;

use Carbon\Carbon;
use ImranAli\SmartTimezone\Support\Timezones;

trait HasTimezone
{
    public static function bootHasTimezone(): void
    {
        static::saving(function ($model) {
            if (! config('smart-timezone.auto_save_timezone', true)) {
                return;
            }

            $column = config('smart-timezone.user_column');

            if (! $column || ! is_null($model->getAttribute($column))) {
                return;
            }

            if (! app()->bound('session')) {
                return;
            }

            $tz = session(config('smart-timezone.session_key', 'user_timezone'));

            if (Timezones::isValid($tz)) {
                $model->setAttribute($column, $tz);
            }
        });
    }

    /**
     * Get the user's timezone with fallback: DB column -> session -> default.
     */
    public function getTimezone(): string
    {
        $column = config('smart-timezone.user_column');

        $dbValue = $column ? $this->getAttribute($column) : null;

        if (Timezones::isValid($dbValue)) {
            return $dbValue;
        }

        $sessionValue = app()->bound('session')
            ? session(config('smart-timezone.session_key', 'user_timezone'))
            : null;

        if (Timezones::isValid($sessionValue)) {
            return $sessionValue;
        }

        return Timezones::fallback(config('smart-timezone.default'));
    }

    /**
     * Get a date attribute converted to the user's current timezone.
     *
     * Unlike Eloquent casts (which cache after first access) this always
     * resolves against the *current* timezone, which is useful when the
     * timezone may have changed mid-request (e.g. right after Auth::login()).
     */
    public function getDateInTimezone(string $key): ?Carbon
    {
        if (! array_key_exists($key, $this->attributes) && ! $this->isFillable($key)) {
            return null;
        }

        $value = $this->getRawOriginal($key);

        if (empty($value)) {
            return null;
        }

        return app('smart-timezone')->toUserTimezone($value);
    }

    /**
     * Scope: filter records by stored timezone.
     */
    public function scopeInTimezone($query, string $timezone)
    {
        $column = config('smart-timezone.user_column');

        return $column ? $query->where($column, $timezone) : $query;
    }
}
