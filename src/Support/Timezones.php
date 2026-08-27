<?php

namespace ImranAli\SmartTimezone\Support;

class Timezones
{
    /**
     * Cached lookup map of valid IANA timezone identifiers.
     *
     * @var array<string, true>|null
     */
    protected static ?array $lookup = null;

    /**
     * Determine whether the given value is a valid IANA timezone identifier.
     *
     * Uses a cached hash map so repeated checks (e.g. once per cast read on a
     * large collection) stay O(1) instead of scanning timezone_identifiers_list().
     */
    public static function isValid(mixed $timezone): bool
    {
        if (! is_string($timezone) || $timezone === '') {
            return false;
        }

        if (self::$lookup === null) {
            self::$lookup = array_fill_keys(timezone_identifiers_list(), true);
        }

        return isset(self::$lookup[$timezone]);
    }

    /**
     * Return the value when it is a valid identifier, otherwise a safe fallback.
     * Guards against a misconfigured `smart-timezone.default` causing Carbon's
     * setTimezone() to throw.
     */
    public static function fallback(mixed $timezone, string $default = 'UTC'): string
    {
        if (self::isValid($timezone)) {
            return $timezone;
        }

        return self::isValid($default) ? $default : 'UTC';
    }

    /**
     * Reset the cached lookup map. Primarily useful in tests.
     */
    public static function flush(): void
    {
        self::$lookup = null;
    }
}
