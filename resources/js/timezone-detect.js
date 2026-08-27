/**
 * SmartTimezone browser detector.
 *
 * Detects the browser's IANA timezone, stores it in a cookie, and (when a
 * CSRF token is available) pushes it to the server so the current session
 * picks it up immediately instead of on the next request.
 */
(function () {
    var COOKIE = 'user_timezone';
    var MAX_AGE = 31536000; // 1 year

    // Endpoint defaults to the package route; override with
    // <meta name="smart-timezone-endpoint" content="/my/prefix/set"> when you
    // change route_prefix in config/smart-timezone.php.
    var endpointMeta = document.querySelector('meta[name="smart-timezone-endpoint"]');
    var ENDPOINT = endpointMeta ? endpointMeta.content : '/_smart-timezone/set';

    function getCookie(name) {
        return document.cookie.split('; ').reduce(function (acc, part) {
            var pair = part.split('=');
            return pair[0] === name ? decodeURIComponent(pair[1] || '') : acc;
        }, '');
    }

    var tz;
    try {
        tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
    } catch (e) {
        return;
    }
    if (!tz) return;

    if (getCookie(COOKIE) === tz) return;

    var secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = COOKIE + '=' + encodeURIComponent(tz) +
        '; path=/; max-age=' + MAX_AGE + '; SameSite=Lax' + secure;

    var csrf = document.querySelector('meta[name="csrf-token"]');
    if (!csrf) return;

    fetch(ENDPOINT, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf.content,
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin',
        body: JSON.stringify({ timezone: tz })
    }).catch(function () {});
})();
