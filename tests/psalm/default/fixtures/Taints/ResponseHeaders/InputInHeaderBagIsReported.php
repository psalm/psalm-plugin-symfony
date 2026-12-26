<?php // Input written to the headers of a response is reported

namespace Taints\ResponseHeaders\InputInHeaderBagIsReported;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class CorsHeaderBag extends ResponseHeaderBag {}

function write(Request $request, Response $response, CorsHeaderBag $cors): void
{
    $input = (string) $request->query->get('input');

    // As the value, one of the values or the name
    $response->headers->set('Access-Control-Allow-Origin', $input); // error: TaintedHeader
    $response->headers->set('Vary', ['Accept', $input]); // error: TaintedHeader
    $response->headers->set($input, 'yes'); // error: TaintedHeader
    $response->headers->add(['Content-Type' => $input]); // error: TaintedHeader
    $response->headers->replace(['Content-Type' => $input]); // error: TaintedHeader
    new ResponseHeaderBag(['Access-Control-Allow-Origin' => $input]); // error: TaintedHeader

    // Location is a header as the others, however it is written
    $response->headers->set('Location', $input); // error: TaintedHeader
    $response->headers->set('location', $input); // error: TaintedHeader

    // Symfony ignores the keys of the values, but Psalm does not know that
    $response->headers->set('Vary', [$input => 'Accept']); // error: TaintedHeader

    // A bag that extends that of the response
    $cors->set('Access-Control-Allow-Origin', $input); // error: TaintedHeader
    $cors->add(['Access-Control-Allow-Origin' => $input]); // error: TaintedHeader
    $cors->replace(['Access-Control-Allow-Origin' => $input]); // error: TaintedHeader

    // Encoded input and an integer have no line breaks, and the server chooses the others
    $response->headers->set('Location', '/account?tab='.rawurlencode($input));
    $response->headers->set('X-Next-Page', (string) ((int) $input + 1));
    $response->headers->set('Content-Language', 'en');
    $response->headers->set('Location', '/exports');
    $response->headers->add(['Cache-Control' => 'no-store']);
}
