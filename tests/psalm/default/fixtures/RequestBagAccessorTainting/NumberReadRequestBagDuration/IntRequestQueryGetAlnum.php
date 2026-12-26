<?php // A number read from a request bag is a duration | (int) $request->query->getAlnum('untrusted')

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\NumberReadRequestBagDuration\IntRequestQueryGetAlnum;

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
        sleep((int) $request->query->getAlnum('untrusted')); // error: TaintedSleep

        return new Response();
    }
}
