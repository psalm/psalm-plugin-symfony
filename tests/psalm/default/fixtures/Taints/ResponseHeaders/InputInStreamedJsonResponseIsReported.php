<?php // Input in the headers of a StreamedJsonResponse is reported, and so are headers of a wrong type

// psalm-tester: requires symfony/http-foundation >=6

namespace Taints\ResponseHeaders\InputInStreamedJsonResponseIsReported;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedJsonResponse;

function input(Request $request): StreamedJsonResponse
{
    // error: TaintedHeader
    return new StreamedJsonResponse(['items' => []], 200, ['Content-Type' => (string) $request->query->get('type')]);
}

function wrongType(): StreamedJsonResponse
{
    // error: InvalidArgument "Argument 3 of Symfony\Component\HttpFoundation\StreamedJsonResponse::__construct expects array<string, array<array-key, string>|string>, but array{'X-Header': stdClass} provided"
    return new StreamedJsonResponse(['items' => []], 200, ['X-Header' => new \stdClass()]);
}
