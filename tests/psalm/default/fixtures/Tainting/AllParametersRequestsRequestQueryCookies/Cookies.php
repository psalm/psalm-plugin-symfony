<?php // All parameters of the Request's request/query/cookies/attributes are exported in the body of a Response object | cookies

// psalm-tester: requires symfony/http-foundation >=6

namespace Tainting\AllParametersRequestsRequestQueryCookies\Cookies;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response(var_export($request->cookies->all(), true)); // error: TaintedHtml
    }
}
