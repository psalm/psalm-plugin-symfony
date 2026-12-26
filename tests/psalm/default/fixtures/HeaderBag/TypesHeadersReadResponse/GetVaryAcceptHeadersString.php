<?php // The types of the headers read from a response | get('Vary', 'Accept') | $headers: string

namespace HeaderBag\TypesHeadersReadResponse\GetVaryAcceptHeadersString;

use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

final class PreloadController
{
    public function index(Response $response): void
    {
        $headers = $response->headers->get('Vary', 'Accept');
        assertType('string', $headers);
    }
}
