<?php // The type of a header depends on the default

namespace HeaderBag;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

function test(Request $request, Response $response): void
{
    assertType('null|string', $request->headers->get('nullable_string'));
    assertType('string', $request->headers->get('string', 'string'));

    assertType('null|string', $response->headers->get('Vary'));
    assertType('string', $response->headers->get('Vary', 'Accept'));
    assertType('list<null|string>', $response->headers->all('Link'));
    assertType('array<string, list<null|string>>', $response->headers->all());
}
