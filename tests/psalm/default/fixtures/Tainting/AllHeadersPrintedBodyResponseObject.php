<?php // All headers are printed in the body of a Response object

// psalm-tester: requires symfony/http-foundation >=6

namespace Tainting\AllHeadersPrintedBodyResponseObject;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response((string) $request->headers); // error: TaintedHtml
    }
}
