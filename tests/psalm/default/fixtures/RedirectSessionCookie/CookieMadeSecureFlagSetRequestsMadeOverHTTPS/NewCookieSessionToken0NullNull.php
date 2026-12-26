<?php // A cookie is made with the secure flag on, or set for the requests made over HTTPS | new Cookie('session', $token, 0, '/', null, null)

namespace RedirectSessionCookie\CookieMadeSecureFlagSetRequestsMadeOverHTTPS\NewCookieSessionToken0NullNull;

use Symfony\Component\HttpFoundation\Cookie;

function remember(string $token): Cookie
{
    return new Cookie('session', $token, 0, '/', null, null);
}
