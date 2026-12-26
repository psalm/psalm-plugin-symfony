<?php // A cookie is made with the secure flag off | Cookie::create('session', $token)->withSecure(false)

namespace RedirectSessionCookie\CookieMadeSecureFlagOff\CookieCreateSessionToken;

use Symfony\Component\HttpFoundation\Cookie;

function remember(string $token): Cookie
{
    // error: InsecureCookie "The cookie is made without the secure flag, so it is also sent over plain HTTP"
    return Cookie::create('session', $token)->withSecure(false);
}
