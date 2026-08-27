# Changelog

All notable changes to `imranali/smart-timezone` are documented here.

## v1.0.0 - 2026-08-27

Initial release.

### Detection & resolution
- Automatic timezone detection for web requests via the `DetectTimezone`
  middleware, trying `header` → `cookie` → `user` → `ip` (order configurable).
- `SetTimezoneFromHeader` middleware for API / SPA / mobile clients that send an
  `X-Timezone` header.
- Deterministic resolution order when rendering dates: request header →
  authenticated user's DB column → session → the model's own column → configured
  default. No "first request after login is wrong" race.
- Every timezone value (header, cookie, request body, DB) is validated against
  `timezone_identifiers_list()` before use; offset-only values are rejected.
- IP detection uses `torann/geoip` when installed and degrades silently when not.

### Casting & helpers
- `TimezoneDateTime` cast — reads stored UTC datetimes in the resolved timezone,
  writes back as UTC. Naive strings on write are treated as the user's
  wall-clock time; values with an explicit offset are respected.
- `HasTimezone` trait for the User model: `getTimezone()`, `getDateInTimezone()`
  (cache-busting fresh conversion), `scopeInTimezone()`, and optional
  auto-persist of a detected zone.
- `SmartTimezone` facade / `smart-timezone` container binding:
  `current()`, `toUserTimezone()`, `format()`, `parseFromStorage()`.
- `@usertime($date)` / `@usertime($date, $format)` Blade directive with
  parenthesis/quote-aware argument parsing.
- `inUserTimezone()` macro on both `Carbon` and `CarbonImmutable`.

### Events
- `Events\TimezoneDetected` (`$timezone`, `$source`, `$request`) fires whenever a
  timezone is resolved into the session — useful for persisting a guest's zone
  onto their account at registration.

### Frontend
- `timezone-detect.js` sets the `user_timezone` cookie (`SameSite=Lax`,
  `Secure` on HTTPS) and POSTs to the session route when a CSRF token is present.
  Endpoint overridable via `<meta name="smart-timezone-endpoint">`.
- Session route is rate-limited (`route_throttle`, default `10,1`) and its
  prefix / middleware are configurable.

### Install
- `php artisan smart-timezone:install` (`--force` to overwrite) publishes the
  config, JS asset, and (optionally) the `users.timezone` migration. The
  migration honours `user_column` and is safe to run when the column exists.
- Middleware auto-registration can be disabled with `register_middleware`
  (aliases `timezone.detect` / `timezone.header` are always available).

### Compatibility
- PHP 8.1–8.4, Laravel 10 / 11 / 12 / 13.
