<?php // A parameter read with get() is used in the body of a Response object

// psalm-tester: requires symfony/http-foundation <8

namespace RequestGet\ParameterReadGetUsedBodyResponseObject;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SearchController
{
    public function __invoke(Request $request): Response
    {
        return new Response((string) $request->get('q')); // error: TaintedHtml
    }
}
