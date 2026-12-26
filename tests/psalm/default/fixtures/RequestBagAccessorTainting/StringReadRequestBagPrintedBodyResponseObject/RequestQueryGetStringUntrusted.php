<?php // A string read from a request bag is printed in the body of a Response object | $request->query->getString('untrusted')

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\StringReadRequestBagPrintedBodyResponseObject\RequestQueryGetStringUntrusted;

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
        return new Response($request->query->getString('untrusted')); // error: TaintedHtml
    }
}
