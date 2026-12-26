<?php // What is read from the parameters, the cookies, the attributes and the headers of a request is input

// psalm-tester: requires symfony/http-foundation >=6

namespace Taints\RequestInput\BagsAreInput;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

function show(Request $request): void
{
    // One parameter
    new Response((string) $request->query->get('untrusted')); // error: TaintedHtml
    new Response((string) $request->request->get('untrusted')); // error: TaintedHtml
    new Response((string) $request->cookies->get('untrusted')); // error: TaintedHtml
    new Response((string) $request->attributes->get('untrusted')); // error: TaintedHtml

    new Response($request->query->getString('untrusted')); // error: TaintedHtml
    new Response($request->request->getString('untrusted')); // error: TaintedHtml
    new Response($request->cookies->getString('untrusted')); // error: TaintedHtml
    new Response($request->attributes->getString('untrusted')); // error: TaintedHtml
    new Response($request->getPayload()->getString('untrusted')); // error: TaintedHtml

    new Response((string) $request->query->filter('untrusted')); // error: TaintedHtml

    // All of them
    new Response(var_export($request->query->all(), true)); // error: TaintedHtml
    new Response(var_export($request->request->all(), true)); // error: TaintedHtml
    new Response(var_export($request->cookies->all(), true)); // error: TaintedHtml
    new Response(var_export($request->attributes->all(), true)); // error: TaintedHtml

    new Response(implode(',', $request->query->keys())); // error: TaintedHtml
    new Response((string) $request->query->getIterator()->current()); // error: TaintedHtml

    // Headers
    new Response($request->headers->get('referer')); // error: TaintedHtml
    new Response($request->headers->get('user-agent')); // error: TaintedHtml
    new Response((string) $request->headers); // error: TaintedHtml
}
