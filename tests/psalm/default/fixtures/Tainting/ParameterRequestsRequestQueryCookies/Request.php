<?php // One parameter of the Request's request/query/cookies/attributes is printed in the body of a Response object | ->request

// psalm-tester: requires symfony/http-foundation >=6

namespace Tainting\ParameterRequestsRequestQueryCookies\Request;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response((string) $request->request->get('untrusted')); // error: TaintedHtml
    }
}
