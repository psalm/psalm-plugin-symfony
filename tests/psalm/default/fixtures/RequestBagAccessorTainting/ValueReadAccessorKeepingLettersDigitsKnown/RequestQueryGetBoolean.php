<?php // A value read with an accessor keeping only letters, digits or a known type is printed in the body of a Response object | $request->query->getBoolean('untrusted') ? 'yes' : 'no'

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\ValueReadAccessorKeepingLettersDigitsKnown\RequestQueryGetBoolean;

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
        return new Response($request->query->getBoolean('untrusted') ? 'yes' : 'no');
    }
}
