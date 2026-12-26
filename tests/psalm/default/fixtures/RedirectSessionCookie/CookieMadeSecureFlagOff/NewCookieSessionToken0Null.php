<?php // A cookie is made with the secure flag off | new Cookie('session', $token, 0, '/', null, false)

namespace RedirectSessionCookie\CookieMadeSecureFlagOff\NewCookieSessionToken0Null;

use Symfony\Component\HttpFoundation\Cookie;

function remember(string $token): Cookie
{
    // error: InsecureCookie "The cookie is made without the secure flag, so it is also sent over plain HTTP"
    return new Cookie('session', $token, 0, '/', null, false);
}
