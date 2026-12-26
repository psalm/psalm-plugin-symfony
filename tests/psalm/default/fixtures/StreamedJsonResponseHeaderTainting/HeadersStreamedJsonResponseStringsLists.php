<?php // The headers of a StreamedJsonResponse are strings or lists of strings

// psalm-tester: requires symfony/http-foundation >=6

namespace StreamedJsonResponseHeaderTainting\HeadersStreamedJsonResponseStringsLists;

use Symfony\Component\HttpFoundation\StreamedJsonResponse;

final class ExportController
{
    public function __invoke(): StreamedJsonResponse
    {
        // error: InvalidArgument "Argument 3 of Symfony\Component\HttpFoundation\StreamedJsonResponse::__construct expects array<string, array<array-key, string>|string>, but array{'X-Header': stdClass} provided"
        return new StreamedJsonResponse(['items' => []], 200, ['X-Header' => new \stdClass()]);
    }
}
