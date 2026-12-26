<?php // One parameter of the Request's request/query/cookies/attributes is printed in the body of a Response object | ->attributes

// psalm-tester: requires symfony/http-foundation >=6

namespace Tainting\ParameterRequestsRequestQueryCookies\Attributes;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response((string) $request->attributes->get('untrusted')); // error: TaintedHtml
    }
}
