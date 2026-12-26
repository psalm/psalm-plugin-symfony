<?php // The types of the headers read from a response | all('Link') | $headers: list<null|string>

namespace HeaderBag\TypesHeadersReadResponse\AllLinkHeadersListNullString;

use Symfony\Component\HttpFoundation\Response;

use function Psalm\Testing\assertType;

final class PreloadController
{
    public function index(Response $response): void
    {
        $headers = $response->headers->all('Link');
        assertType('list<null|string>', $headers);
    }
}
