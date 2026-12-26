<?php // A value read with an accessor keeping only letters, digits or a known type is printed in the body of a Response object | $request->query->getEnum('untrusted', Status::class)->value ?? ''

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\ValueReadAccessorKeepingLettersDigitsKnown\RequestQueryGetEnumUntrusted;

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
        return new Response($request->query->getEnum('untrusted', Status::class)->value ?? '');
    }
}
