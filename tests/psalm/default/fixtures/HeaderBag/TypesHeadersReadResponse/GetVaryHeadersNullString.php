<?php // The types of the headers read from a response | get('Vary') | $headers: null|string

namespace HeaderBag\TypesHeadersReadResponse\GetVaryHeadersNullString;

use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

final class PreloadController
{
    public function index(Response $response): void
    {
        $headers = $response->headers->get('Vary');
        assertType('null|string', $headers);
    }
}
