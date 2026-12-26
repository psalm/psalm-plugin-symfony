<?php // All parameters of the Request's request/query/cookies/attributes are exported in the body of a Response object | attributes

// psalm-tester: requires symfony/http-foundation >=6

namespace Tainting\AllParametersRequestsRequestQueryCookies\Attributes;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response(var_export($request->attributes->all(), true)); // error: TaintedHtml
    }
}
