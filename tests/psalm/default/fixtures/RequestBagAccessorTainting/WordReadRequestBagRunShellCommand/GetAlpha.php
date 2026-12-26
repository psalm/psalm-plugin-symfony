<?php // A word read from a request bag is run as a shell command | getAlpha

// psalm-tester: requires symfony/http-foundation >=6

namespace RequestBagAccessorTainting\WordReadRequestBagRunShellCommand\GetAlpha;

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
        return new Response((string) shell_exec($request->query->getAlpha('untrusted'))); // error: TaintedShell
    }
}
