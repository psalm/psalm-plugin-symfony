<?php // A number read from a request bag is a duration | $request->query->getInt('untrusted')

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\NumberReadRequestBagDuration\RequestQueryGetIntUntrusted;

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
        sleep($request->query->getInt('untrusted')); // error: TaintedSleep

        return new Response();
    }
}
