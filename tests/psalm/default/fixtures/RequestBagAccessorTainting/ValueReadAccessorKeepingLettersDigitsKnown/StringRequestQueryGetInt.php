<?php // A value read with an accessor keeping only letters, digits or a known type is printed in the body of a Response object | (string) $request->query->getInt('untrusted')

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\ValueReadAccessorKeepingLettersDigitsKnown\StringRequestQueryGetInt;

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
        return new Response((string) $request->query->getInt('untrusted'));
    }
}
