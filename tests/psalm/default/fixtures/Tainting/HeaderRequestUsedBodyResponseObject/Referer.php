<?php // A header of the request is used in the body of a Response object | referer

// psalm-tester: requires symfony/http-foundation >=6

namespace Tainting\HeaderRequestUsedBodyResponseObject\Referer;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response($request->headers->get('referer')); // error: TaintedHtml
    }
}
