<?php // The headers of a request are input, and only those of a response are sent to the client

namespace Taints\ResponseHeaders\OnlyRequestHeadersAreInput;

use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

function read(Request $request, Response $response): void
{
    // error: TaintedHeader
    $response->headers->set('Content-Language', (string) $request->headers->get('Accept-Language'));

    // The server wrote the headers of the response
    $policy = $response->headers->get('Permissions-Policy') ?? 'camera=()';
    $response->headers->set('Permissions-Policy', $policy.', ch-dpr=(self)');
}

function write(Request $request, HeaderBag $headers): void
{
    $input = 'Bearer '.(string) $request->query->get('token');

    $request->headers->set('Authorization', $input);
    $request->headers->add(['Authorization' => $input]);
    $request->headers->replace(['Authorization' => $input]);

    // Not known to be the headers of a response
    $headers->set('Authorization', $input);
}
