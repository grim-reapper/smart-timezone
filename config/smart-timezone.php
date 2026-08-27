<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default timezone
    |--------------------------------------------------------------------------
    |
    | Used when no timezone can be detected for the current user/request.
    |
    */
    'default' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Detection order (web requests)
    |--------------------------------------------------------------------------
    |
    | Sources are tried in order until one yields a valid IANA timezone.
    | Available: 'header', 'cookie', 'user', 'ip'.
    |
    */
    'detect_from' => ['header', 'cookie', 'user', 'ip'],

    /*
    |--------------------------------------------------------------------------
    | API header
    |--------------------------------------------------------------------------
    |
    | Header name mobile/SPA clients send with an IANA timezone identifier.
    |
    */
    'api_header' => env('SMART_TIMEZONE_HEADER', 'X-Timezone'),

    /*
    |--------------------------------------------------------------------------
    | User model timezone column
    |--------------------------------------------------------------------------
    |
    | Column on the authenticated user model that stores their timezone.
    | Set to null to disable all DB reads/writes of the timezone.
    |
    */
    'user_column' => 'timezone',

    /*
    |--------------------------------------------------------------------------
    | Automatically persist a detected timezone to the user model
    |--------------------------------------------------------------------------
    |
    | When true, the HasTimezone trait fills the user_column from the detected
    | session timezone on save (only when the column is currently null).
    |
    */
    'auto_save_timezone' => true,

    /*
    |--------------------------------------------------------------------------
    | Cookie
    |--------------------------------------------------------------------------
    */
    'cookie_name' => 'user_timezone',
    'cookie_lifetime' => 31536000, // seconds (1 year)
    'cookie_same_site' => 'Lax',
    // null = auto (Secure when the request is HTTPS), true/false to force.
    'cookie_secure' => null,

    /*
    |--------------------------------------------------------------------------
    | Session
    |--------------------------------------------------------------------------
    */
    'session_key' => 'user_timezone',

    /*
    |--------------------------------------------------------------------------
    | Middleware registration
    |--------------------------------------------------------------------------
    |
    | When true the package pushes DetectTimezone onto the "web" group and
    | SetTimezoneFromHeader onto the "api" group automatically. Set to false
    | to wire the middleware yourself. The aliases 'timezone.detect' and
    | 'timezone.header' are always registered.
    |
    */
    'register_middleware' => true,

    /*
    |--------------------------------------------------------------------------
    | JS detection route
    |--------------------------------------------------------------------------
    |
    | The middleware and this route dispatch ImranAli\SmartTimezone\Events\
    | TimezoneDetected whenever a timezone is resolved into the session.
    |
    */
    'enable_js_route' => true,
    'route_prefix' => '_smart-timezone',
    'route_middleware' => ['web'],
    // Rate limiter string applied to the set route, or null to disable.
    'route_throttle' => '10,1',
];
