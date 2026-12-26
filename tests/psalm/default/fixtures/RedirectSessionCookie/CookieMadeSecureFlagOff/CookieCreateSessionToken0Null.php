<?php // A cookie is made with the secure flag off | Cookie::create('session', $token, 0, '/', null, false, true, false, 'lax')

namespace RedirectSessionCookie\CookieMadeSecureFlagOff\CookieCreateSessionToken0Null;

use Symfony\Component\HttpFoundation\Cookie;

function remember(string $token): Cookie
{
    // error: InsecureCookie "The cookie is made without the secure flag, so it is also sent over plain HTTP"
    return Cookie::create('session', $token, 0, '/', null, false, true, false, 'lax');
}
