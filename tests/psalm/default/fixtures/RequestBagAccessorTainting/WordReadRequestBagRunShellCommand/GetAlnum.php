<?php // A word read from a request bag is run as a shell command | getAlnum

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\WordReadRequestBagRunShellCommand\GetAlnum;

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
        return new Response((string) shell_exec($request->query->getAlnum('untrusted'))); // error: TaintedShell
    }
}
