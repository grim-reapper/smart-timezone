<?php

namespace ImranAli\SmartTimezone\Events;

use Illuminate\Http\Request;

/**
 * Fired whenever SmartTimezone resolves a timezone for the current context and
 * writes it to the session — via the web detection middleware, the API header
 * middleware, or the JS detection route.
 *
 * Listen for this to, for example, persist a guest's detected timezone onto
 * their account the moment they register or log in.
 */
class TimezoneDetected
{
    /**
     * @param  string  $timezone  The resolved IANA identifier.
     * @param  string  $source  One of: header, cookie, user, ip, route, default.
     * @param  Request|null  $request  The request that triggered detection, if any.
     */
    public function __construct(
        public readonly string $timezone,
        public readonly string $source,
        public readonly ?Request $request = null,
    ) {}
}
