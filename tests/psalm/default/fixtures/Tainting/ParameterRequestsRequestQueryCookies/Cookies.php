<?php // One parameter of the Request's request/query/cookies/attributes is printed in the body of a Response object | ->cookies

// psalm-tester: requires symfony/http-foundation >=6

namespace Tainting\ParameterRequestsRequestQueryCookies\Cookies;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response((string) $request->cookies->get('untrusted')); // error: TaintedHtml
    }
}
