<?php // A cookie is made with the secure flag on, or set for the requests made over HTTPS | Cookie::create('session', $token, 0, '/', null, true)

namespace RedirectSessionCookie\CookieMadeSecureFlagSetRequestsMadeOverHTTPS\CookieCreateSessionToken0Null;

use Symfony\Component\HttpFoundation\Cookie;

function remember(string $token): Cookie
{
    return Cookie::create('session', $token, 0, '/', null, true);
}
