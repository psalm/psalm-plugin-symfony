<?php // A cookie made with the secure flag off is reported, one without the flag is not

namespace InsecureCookie;

use Symfony\Component\HttpFoundation\Cookie;

function make(string $token): void
{
    // error: InsecureCookie "The cookie is made without the secure flag, so it is also sent over plain HTTP"
    new Cookie('session', $token, 0, '/', null, false);
    // error: InsecureCookie "The cookie is made without the secure flag, so it is also sent over plain HTTP"
    Cookie::create('session', $token, 0, '/', null, false, true, false, 'lax');
    // error: InsecureCookie "The cookie is made without the secure flag, so it is also sent over plain HTTP"
    Cookie::create('session', $token)->withSecure(false);

    Cookie::create('session', $token, 0, '/', null, true);
    // Without the flag, Symfony sets it for a request made over HTTPS
    new Cookie('session', $token, 0, '/', null, null);
    Cookie::create('session', $token);
}

/** @param class-string $class */
function makeOfUnknownClass(string $class): object
{
    // error: MixedMethodCall
    return new $class('session', 'token', 0, '/', null, false);
}
