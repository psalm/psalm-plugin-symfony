<?php // What Request::get() returns is input

// psalm-tester: requires symfony/http-foundation <8

namespace Taints\RequestInput\RequestGetIsInput;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

function search(Request $request): Response
{
    return new Response((string) $request->get('q')); // error: TaintedHtml
}
