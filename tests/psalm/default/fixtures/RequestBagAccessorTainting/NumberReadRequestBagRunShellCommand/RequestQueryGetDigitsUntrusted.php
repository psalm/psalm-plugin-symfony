<?php // A number read from a request bag is run as a shell command | $request->query->getDigits('untrusted')

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\NumberReadRequestBagRunShellCommand\RequestQueryGetDigitsUntrusted;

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
        return new Response((string) shell_exec('sleep '.$request->query->getDigits('untrusted')));
    }
}
