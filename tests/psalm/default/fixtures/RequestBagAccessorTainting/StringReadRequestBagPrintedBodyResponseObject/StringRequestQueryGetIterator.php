<?php // A string read from a request bag is printed in the body of a Response object | (string) $request->query->getIterator()->current()

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\StringReadRequestBagPrintedBodyResponseObject\StringRequestQueryGetIterator;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

enum Status: string
{
    case Draft = 'draft';
}

final class MyController
{
    public function __invoke(Request $request): Response
    {
        return new Response((string) $request->query->getIterator()->current()); // error: TaintedHtml
    }
}
