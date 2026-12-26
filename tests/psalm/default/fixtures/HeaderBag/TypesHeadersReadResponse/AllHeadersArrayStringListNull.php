<?php // The types of the headers read from a response | all() | $headers: array<string, list<null|string>>

namespace HeaderBag\TypesHeadersReadResponse\AllHeadersArrayStringListNull;

use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

final class PreloadController
{
    public function index(Response $response): void
    {
        $headers = $response->headers->all();
        assertType('array<string, list<null|string>>', $headers);
    }
}
